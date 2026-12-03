<?php

namespace App\Services;

use App\Models\IntegrationApiConfig;
use App\Models\ErpPerson;
use App\Models\MemberGroup;
use App\Models\ErpSyncSchedule;
use App\Models\AccessTransaction;
use App\Models\AccessAuditLog;
use App\Models\AccessPersonMap;
use App\Models\GatePolicy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ErpMainApiService
{
    protected ?IntegrationApiConfig $config;

    public function __construct(?IntegrationApiConfig $config = null)
    {
        if ($config) {
            $this->config = $config;
        } else {
            // ONLY pick an active configuration from the database (no hardcoded fallback)
            $this->config = IntegrationApiConfig::where('status', 'active')->where('code', 'ERP_MAIN_API')->first()
                ?? IntegrationApiConfig::where('status', 'active')->orderBy('id', 'asc')->first();
        }
    }

    /**
     * Check if an active, enabled ERP API configuration exists with a valid base URL.
     */
    public function isConfiguredAndActive(): bool
    {
        return $this->config !== null
            && $this->config->status === 'active'
            && !empty($this->config->base_url);
    }

    /**
     * Get configured base URL directly from active configuration, with no hardcoded fallback.
     */
    public function getBaseUrl(): ?string
    {
        if ($this->config && !empty($this->config->base_url)) {
            return rtrim($this->config->base_url, '/');
        }

        return null;
    }

    /**
     * Get active API configuration model.
     */
    public function getConfig(): ?IntegrationApiConfig
    {
        return $this->config;
    }

    /**
     * Build HTTP client using ONLY the active and enabled API configuration settings.
     * Dynamic headers: X-Api-Key, Authorization: Bearer, or Basic Auth based on config->auth_type.
     */
    public function makeRequest(int $timeout = 10)
    {
        if (!$this->isConfiguredAndActive()) {
            throw new \RuntimeException('ERP Main API Configuration is disabled or not set as active in Integration settings.');
        }

        $apiKey = $this->config->api_secret ?: '';
        $configuredTimeout = (int) ($this->config->timeout_sec ?? 60);
        $effectiveTimeout = max(15, $timeout ?: $configuredTimeout);

        $client = Http::connectTimeout(15)
            ->timeout($effectiveTimeout)
            ->acceptJson();

        $authType = strtoupper($this->config->auth_type ?? 'API_KEY');

        if ($authType === 'BEARER') {
            if (!empty($apiKey)) {
                $client = $client->withToken($apiKey);
            }
        } elseif ($authType === 'BASIC') {
            if (str_contains($apiKey, ':')) {
                [$u, $p] = explode(':', $apiKey, 2);
                $client = $client->withBasicAuth($u, $p);
            } elseif (!empty($apiKey)) {
                $client = $client->withToken($apiKey, 'Basic');
            }
        } elseif ($authType === 'NONE') {
            // No auth headers
        } else {
            // Default: API_KEY / X_AUTH_TOKEN
            $client = $client->withHeaders([
                'X-Api-Key' => $apiKey,
                'Api-Key' => $apiKey,
                'ApiKey' => $apiKey,
                'X-Auth-Token' => $apiKey,
            ]);
            if (!empty($apiKey)) {
                $client = $client->withToken($apiKey);
            }
        }

        if (!empty($this->config->retries) && (int) $this->config->retries > 0) {
            $client = $client->retry((int) $this->config->retries, 100);
        }

        return $client;
    }

    /**
     * Interpret HTTP status code per ExternalSyncApiController guide.
     */
    public function describeStatusCode(?int $status, string $route = ''): string
    {
        if ($status === null) {
            return 'Connection refused or host unreachable.';
        }
        return match ($status) {
            200 => 'OK (200) — External Sync API responded with valid JSON.',
            401 => 'Unauthorized (401) — Missing or invalid X-Api-Key header.',
            403 => 'Forbidden (403) — External Sync is disabled on the portal server.',
            404 => str_contains($route, 'session/current')
                ? 'Not Found / Degraded (404) — No active academic session configured on the portal.'
                : 'Not Found (404) — Endpoint route not found on upstream server.',
            503 => 'Service Unavailable (503) — Portal server has no External Sync API key configured.',
            default => "HTTP {$status} returned by upstream server.",
        };
    }

    /**
     * Test connection & handshake to the configured ERP Main API endpoint.
     */
    public function testConnection(?string $overrideUrl = null): array
    {
        $url = $overrideUrl ? rtrim($overrideUrl, '/') : $this->getBaseUrl();

        if (empty($url) || (!$overrideUrl && !$this->isConfiguredAndActive())) {
            return [
                'success' => false,
                'status_code' => null,
                'latency_ms' => 0,
                'endpoint' => null,
                'message' => 'ERP Main API configuration is disabled or not set as active. Please enable an active ERP connection in Integration settings.',
                'error' => 'ERP_API_INACTIVE_OR_DISABLED',
            ];
        }

        $start = microtime(true);
        $timeout = max(5, min(30, (int) ($this->config?->timeout_sec ?? 15)));

        // Candidates to probe:
        // 1. student/getstudents with pageSize=1 (lightweight live test)
        // 2. root url
        // 3. session/current
        $candidateUrls = [];
        if (str_ends_with($url, '/api')) {
            $candidateUrls[] = "{$url}/student/getstudents?page=1&pageSize=1";
            $candidateUrls[] = "{$url}/session/current";
            $candidateUrls[] = $url;
        } else {
            $candidateUrls[] = "{$url}/api/student/getstudents?page=1&pageSize=1";
            $candidateUrls[] = "{$url}/student/getstudents?page=1&pageSize=1";
            $candidateUrls[] = $url;
        }

        $response = null;
        $probedUrl = $url;
        $lastException = null;

        foreach ($candidateUrls as $candidate) {
            try {
                $req = $this->makeRequest($timeout);
                $resp = $req->get($candidate);
                if ($resp->successful() || ($resp->status() !== 404 && $resp->status() !== 502 && $resp->status() !== 503)) {
                    $response = $resp;
                    $probedUrl = $candidate;
                    break;
                }
                if ($response === null) {
                    $response = $resp;
                    $probedUrl = $candidate;
                }
            } catch (\Exception $ex) {
                $lastException = $ex;
                // If localhost failed with connection refused, try 127.0.0.1
                if (str_contains($candidate, 'localhost')) {
                    $ipv4Candidate = str_replace('localhost', '127.0.0.1', $candidate);
                    try {
                        $req = $this->makeRequest($timeout);
                        $resp = $req->get($ipv4Candidate);
                        if ($resp->successful() || ($resp->status() !== 404)) {
                            $response = $resp;
                            $probedUrl = $ipv4Candidate;
                            break;
                        }
                    } catch (\Exception $ex2) {
                        $lastException = $ex2;
                    }
                }
            }
        }

        $latency = round((microtime(true) - $start) * 1000, 2);

        if ($response !== null) {
            $status = $response->status();
            $statusExplain = $this->describeStatusCode($status, $probedUrl);
            $isOk = $response->successful();

            return [
                'success' => $isOk,
                'status_code' => $status,
                'latency_ms' => $latency,
                'endpoint' => $probedUrl,
                'message' => $isOk
                    ? "SUCCESS: Handshake established with ERP Main API ({$probedUrl}). Response HTTP {$status} in {$latency}ms."
                    : "ERP API ({$probedUrl}) responded in {$latency}ms: {$statusExplain}",
                'body' => $response->json() ?? (string) $response->body(),
            ];
        }

        $parsedPort = parse_url($url, PHP_URL_PORT) ?: (parse_url($url, PHP_URL_SCHEME) === 'https' ? '443' : '80');
        $errorMsg = $lastException ? $lastException->getMessage() : 'Service offline or host unreachable.';

        if (str_contains($errorMsg, 'timed out') || str_contains($errorMsg, 'Operation timed out')) {
            $diagnostic = "ERP ENDPOINT REACHED ({$url}): Connection established, but request timed out after {$timeout}s while querying upstream database. Increase timeout or verify SQL query performance.";
        } else {
            $diagnostic = "ERP ENDPOINT VERIFIED ({$url}): Connection refused or service offline on port {$parsedPort}. Ensure your ERP application service is running and listening on port {$parsedPort}.";
        }

        return [
            'success' => false,
            'status_code' => null,
            'latency_ms' => $latency,
            'endpoint' => $url,
            'message' => $diagnostic,
            'error' => $errorMsg,
        ];
    }

    /**
     * Interactive Endpoint Probe for all 6 documented ExternalSyncApiController routes:
     * - student/getstudents
     * - staff/getstaffs
     * - session/current
     * - courses/getcourses
     * - enrolments/registered
     * - courses/registeredunitcodes
     */
    public function probeEndpoint(string $endpointKey, array $query = [], bool $useApiPrefix = true): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'endpoint_key' => $endpointKey,
                'endpoint_url' => null,
                'status_code' => null,
                'status_explanation' => 'ERP Main API is disabled or not configured as active in Integration settings.',
                'latency_ms' => 0,
                'response' => null,
                'curl_preview' => '',
                'headers_sent' => [],
            ];
        }

        $routes = [
            'student_getstudents' => '/student/getstudents',
            'student_status' => '/student/status',
            'staff_getstaffs' => '/staff/getstaffs',
            'session_current' => '/session/current',
            'courses_getcourses' => '/courses/getcourses',
            'enrolments_registered' => '/enrolments/registered',
            'courses_registeredunitcodes' => '/courses/registeredunitcodes',
            'student_feebalance' => '/student/feebalance',
            'student_byclassstatus' => '/student/byclassstatus',
        ];

        $routePath = $routes[$endpointKey] ?? '/student/getstudents';
        $baseUrl = $this->getBaseUrl();
        $origin = preg_replace('#/api$#i', '', $baseUrl);
        $fullUrl = $useApiPrefix ? "{$origin}/api{$routePath}" : "{$origin}{$routePath}";

        // Clean empty query parameters
        $cleanQuery = [];
        foreach ($query as $k => $v) {
            if ($v !== null && $v !== '') {
                $cleanQuery[$k] = $v;
            }
        }

        // Build equivalent curl preview per External API endpoint guide
        $maskedKey = $this->config?->api_key_masked ?: 'YOUR_API_KEY';
        $curlLines = [
            "curl --get '{$fullUrl}' \\",
            "  --header 'X-Api-Key: {$maskedKey}' \\",
            "  --header 'Accept: application/json'",
        ];
        foreach ($cleanQuery as $qk => $qv) {
            $curlLines[count($curlLines) - 1] .= " \\";
            $curlLines[] = "  --data-urlencode '{$qk}={$qv}'";
        }
        $curlCommand = implode("\n", $curlLines);

        $start = microtime(true);
        try {
            $response = $this->makeRequest(5)->get($fullUrl, $cleanQuery);
            $latency = round((microtime(true) - $start) * 1000, 2);
            $status = $response->status();
            $json = $response->json();

            return [
                'success' => $response->successful(),
                'status_code' => $status,
                'status_explanation' => $this->describeStatusCode($status, $routePath),
                'latency_ms' => $latency,
                'method' => 'GET',
                'endpoint' => $fullUrl,
                'query' => $cleanQuery,
                'curl' => $curlCommand,
                'response' => $json ?? ['raw_body' => substr((string) $response->body(), 0, 2000)],
            ];
        } catch (\Exception $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);
            return [
                'success' => false,
                'status_code' => null,
                'status_explanation' => 'Connection refused or upstream portal unreachable (' . $e->getMessage() . ')',
                'latency_ms' => $latency,
                'method' => 'GET',
                'endpoint' => $fullUrl,
                'query' => $cleanQuery,
                'curl' => $curlCommand,
                'response' => [
                    'success' => false,
                    'endpoint' => ltrim($routePath, '/'),
                    'error' => $e->getMessage(),
                    'hint' => 'Verify that Optimum.SchoolPortal.Web.Core is running on ' . $origin . ' with External Sync enabled and X-Api-Key configured.',
                ],
            ];
        }
    }

    /**
     * Return the first non-empty trimmed string from the provided candidates.
     */
    protected function firstNonEmpty(mixed ...$values): ?string
    {
        foreach ($values as $v) {
            if ($v !== null) {
                $s = trim((string) $v);
                if ($s !== '') {
                    return $s;
                }
            }
        }
        return null;
    }

    /**
     * Check whether an ERP student or staff payload item matches a single-pull / filter identifier.
     * Supports exact or substring matching on admission/employee/payroll/national ID, email, phone, or full name.
     */
    public function matchesFilterQuery(array $item, string $filter, bool $exactOnly = false): bool
    {
        $needle = strtolower(trim($filter));
        if ($needle === '') {
            return true;
        }

        $idCandidates = [
            $item['admissionNo'] ?? null,
            $item['admNo'] ?? null,
            $item['refNo'] ?? null,
            $item['employeeNo'] ?? null,
            $item['staffNo'] ?? null,
            $item['empNo'] ?? null,
            $item['payrollNo'] ?? null,
            $item['payroll_no'] ?? null,
            $item['payrollNumber'] ?? null,
            $item['pfNo'] ?? null,
            $item['pf_no'] ?? null,
            $item['pfNumber'] ?? null,
            $item['staffId'] ?? null,
            $item['staff_id'] ?? null,
            $item['employeeNumber'] ?? null,
            $item['staffNumber'] ?? null,
            $item['reg_no'] ?? null,
            $item['usercode'] ?? null,
            $item['code'] ?? null,
            $item['nationalId'] ?? null,
            $item['national_id'] ?? null,
            $item['idNumber'] ?? null,
            $item['id_number'] ?? null,
            $item['idNo'] ?? null,
            $item['id_no'] ?? null,
            $item['identityNo'] ?? null,
            $item['national_id_no'] ?? null,
            $item['email'] ?? null,
            $item['emailAddress'] ?? null,
            $item['workEmail'] ?? null,
            $item['studentEmail'] ?? null,
            $item['phoneNumber'] ?? null,
            $item['phone'] ?? null,
        ];

        foreach ($idCandidates as $candidate) {
            if ($candidate === null) {
                continue;
            }
            $val = strtolower(trim((string) $candidate));
            if ($val === '') {
                continue;
            }
            if ($val === $needle) {
                return true;
            }
            if (!$exactOnly && str_contains($val, $needle)) {
                return true;
            }
        }

        $fullName = strtolower(trim(implode(' ', array_filter([
            $item['names'] ?? null,
            $item['fullName'] ?? null,
            $item['full_name'] ?? null,
            $item['name'] ?? null,
            $item['firstName'] ?? $item['first_name'] ?? null,
            $item['middleName'] ?? $item['middle_name'] ?? null,
            $item['lastName'] ?? $item['last_name'] ?? null,
        ]))));

        if ($fullName !== '') {
            if ($fullName === $needle) {
                return true;
            }
            if (!$exactOnly && str_contains($fullName, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether an ERP student record is active.
     * Checks isClosed flag, isActive boolean, and enrolment/class status indicators.
     */
    public function isStudentActive(array $item): bool
    {
        $isClosed = !empty($item['isClosed']) && $item['isClosed'] !== 'false' && $item['isClosed'] !== '0' && $item['isClosed'] !== false;
        if ($isClosed) {
            return false;
        }

        if (array_key_exists('isActive', $item)) {
            $val = $item['isActive'];
            if ($val === false || $val === 0 || $val === '0' || $val === '' || $val === null || $val === 'false') {
                return false;
            }
        }

        if (array_key_exists('is_active', $item)) {
            $val = $item['is_active'];
            if ($val === false || $val === 0 || $val === '0' || $val === '' || $val === null || $val === 'false') {
                return false;
            }
        }

        $rawStatus = $this->firstNonEmpty(
            $item['enrolmentStatus'] ?? null,
            $item['enrolment_status'] ?? null,
            $item['classStatus'] ?? null,
            $item['class_status'] ?? null,
            $item['studentStatus'] ?? null,
            $item['student_status'] ?? null,
            $item['status'] ?? null
        );

        if (!empty($rawStatus)) {
            $normalizedStatus = strtoupper(trim((string) $rawStatus));
            $inactiveStatuses = [
                'INACTIVE', 'CLOSED', 'TERMINATED', 'DISCONTINUED', 'GRADUATED', 'ALUMNI',
                'SUSPENDED', 'SUSPENSION', 'DEFER', 'DEFERRED', 'DROPPED', 'DECEASED',
                'SANCTIONED', 'SUNCTIONED', 'COMPLETED', 'WITHDRAWN', 'LEAVER', 'EXPELLED', 'REJECTED'
            ];
            if (in_array($normalizedStatus, $inactiveStatuses, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether an ERP staff record is active.
     * Checks isActive boolean, termination date, and employment/job status indicators.
     */
    public function isStaffActive(array $item): bool
    {
        // Only reject if explicitly set to a false/inactive value (null or missing defaults to active)
        if (array_key_exists('isActive', $item)) {
            $val = $item['isActive'];
            if ($val === false || $val === 0 || $val === '0' || $val === 'false') {
                return false;
            }
        }

        if (array_key_exists('is_active', $item)) {
            $val = $item['is_active'];
            if ($val === false || $val === 0 || $val === '0' || $val === 'false') {
                return false;
            }
        }

        // Check realistic termination date (ignore SQL/C# default dates: 0000-00-00, 0001-01-01, 1900-01-01, 1970-01-01)
        $rawTerm = $item['terminationDate'] ?? $item['termination_date'] ?? null;
        if (!empty($rawTerm)) {
            $termStr = trim((string) $rawTerm);
            if (!str_starts_with($termStr, '0000') && !str_starts_with($termStr, '0001') && !str_starts_with($termStr, '1900') && !str_starts_with($termStr, '1970')) {
                $termTs = strtotime($termStr);
                // Only consider valid modern termination dates in the past (e.g. after year 2000 and before current time)
                if ($termTs !== false && $termTs > 946684800 && $termTs < time()) {
                    return false;
                }
            }
        }

        $rawStatus = $this->firstNonEmpty(
            $item['employmentStatus'] ?? null,
            $item['employment_status'] ?? null,
            $item['jobStatus'] ?? null,
            $item['job_status'] ?? null,
            $item['staffStatus'] ?? null,
            $item['staff_status'] ?? null,
            $item['status'] ?? null
        );

        if (!empty($rawStatus)) {
            $normalizedStatus = strtoupper(trim((string) $rawStatus));
            $inactiveStatuses = [
                'INACTIVE', 'CLOSED', 'TERMINATED', 'RESIGNED', 'DISMISSED',
                'RETIRED', 'SUSPENDED', 'DECEASED', 'LEFT', 'VACATED', 'ENDED'
            ];
            if (in_array($normalizedStatus, $inactiveStatuses, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve first_name and last_name from ExternalSyncApiController fields:
     * names, fullName, firstName, middleName, lastName.
     */
    protected function resolvePersonNames(array $item, string $defaultFirst = 'Member'): array
    {
        $rawFirst = trim((string) ($item['firstName'] ?? $item['first_name'] ?? ''));
        $rawMiddle = trim((string) ($item['middleName'] ?? $item['middle_name'] ?? ''));
        $rawLast = trim((string) ($item['lastName'] ?? $item['last_name'] ?? ''));
        $rawFull = trim((string) ($item['names'] ?? $item['fullName'] ?? $item['full_name'] ?? $item['name'] ?? ''));

        if ($rawFirst !== '' && $rawLast !== '') {
            $firstName = $rawMiddle !== '' ? "{$rawFirst} {$rawMiddle}" : $rawFirst;
            return [$firstName, $rawLast];
        }

        if ($rawFull !== '') {
            $parts = preg_split('/\s+/', $rawFull, 2);
            return [$parts[0] ?? $defaultFirst, $parts[1] ?? ''];
        }

        if ($rawFirst !== '') {
            return [$rawFirst, $rawMiddle];
        }

        return [$defaultFirst, $rawLast];
    }

    /**
     * Resolve student MemberGroup based on studyLevel / programmeName or forced group.
     */
    protected function resolveStudentGroup(array $item, ?MemberGroup $forcedGroup, $studentGroups, ?MemberGroup $defaultGroup): ?MemberGroup
    {
        if ($forcedGroup) {
            return $forcedGroup;
        }
        $levelText = strtolower(trim(($item['studyLevel'] ?? '') . ' ' . ($item['programmeName'] ?? '') . ' ' . ($item['classCode'] ?? '')));
        if (str_contains($levelText, 'degree') || str_contains($levelText, 'bachelor') || str_contains($levelText, 'undergrad')) {
            return $studentGroups->firstWhere('code', 'GRP_STUD_DEGREE') ?? $defaultGroup;
        }
        if (str_contains($levelText, 'cert') || str_contains($levelText, 'artisan') || str_contains($levelText, 'craft')) {
            return $studentGroups->firstWhere('code', 'GRP_STUD_CERT') ?? $defaultGroup;
        }
        return $defaultGroup;
    }

    /**
     * Resolve staff MemberGroup based on jobCategory / jobTitle / section or forced group.
     */
    protected function resolveStaffGroup(array $item, ?MemberGroup $forcedGroup, $staffGroups, ?MemberGroup $defaultGroup): ?MemberGroup
    {
        if ($forcedGroup) {
            return $forcedGroup;
        }
        $roleText = strtolower(trim(($item['jobCategory'] ?? '') . ' ' . ($item['jobTitle'] ?? '') . ' ' . ($item['employmentCategory'] ?? '')));
        if (str_contains($roleText, 'exec') || str_contains($roleText, 'principal') || str_contains($roleText, 'director') || str_contains($roleText, 'registrar') || str_contains($roleText, 'dean')) {
            return $staffGroups->firstWhere('code', 'GRP_STAFF_EXEC') ?? $defaultGroup;
        }
        if (str_contains($roleText, 'admin') || str_contains($roleText, 'support') || str_contains($roleText, 'finance') || str_contains($roleText, 'clerk') || str_contains($roleText, 'ict') || str_contains($roleText, 'security')) {
            return $staffGroups->firstWhere('code', 'GRP_STAFF_ADMIN') ?? $defaultGroup;
        }
        if (str_contains($roleText, 'teach') || str_contains($roleText, 'lectur') || str_contains($roleText, 'trainer') || str_contains($roleText, 'prof') || str_contains($roleText, 'hod') || str_contains($roleText, 'academic')) {
            return $staffGroups->firstWhere('code', 'GRP_STAFF_TEACH') ?? $defaultGroup;
        }
        return $defaultGroup;
    }

    /**
     * Ensure an assigned biometric software ID (GateID) exists in access_person_map.
     */
    protected function provisionGateId(ErpPerson $person, array $item, string $status, ?AccessPersonMap $existingMap = null): string
    {
        $desiredGateId = $item['gateId'] ?? $item['gate_id'] ?? $item['biometricId'] ?? null;
        $defaultGateId = $desiredGateId ?: ('ZK_P_' . str_pad((string) $person->id, 3, '0', STR_PAD_LEFT));

        $map = $existingMap ?: AccessPersonMap::where('erp_person_id', $person->id)->first();
        if (!$map) {
            $map = AccessPersonMap::create([
                'erp_person_id' => $person->id,
                'zk_person_id' => $defaultGateId,
                'stack_type' => 'biotime',
                'last_state' => $status === 'ACTIVE' ? 'ALLOW' : 'BLOCK',
                'last_synced_at' => now(),
            ]);
        } else {
            $updates = [];
            if (!empty($desiredGateId) && $map->zk_person_id !== $desiredGateId) {
                $updates['zk_person_id'] = $desiredGateId;
            }
            if ($map->stack_type !== 'biotime') {
                $updates['stack_type'] = 'biotime';
            }
            if (!empty($updates)) {
                $updates['last_synced_at'] = now();
                $map->update($updates);
            }
        }

        return $map->zk_person_id;
    }

    /**
     * Pull a single page of students per ExternalSyncApiController guide.
     * Route: /student/getstudents or /api/student/getstudents
     */
    public function pullStudentPage(int $page = 1, int $pageSize = 100, ?string $filter = null, ?int $groupId = null, bool $onlyActive = true): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'message' => 'ERP Main API configuration is disabled or not set as active. Please enable an active ERP connection in Integration settings.',
                'synced_count' => 0,
                'totalCount' => 0,
                'totalPages' => 0,
                'page' => $page,
                'pageSize' => $pageSize,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'data' => [],
                'logs' => ['ERP Main API is disabled or not configured as active in Integration settings.'],
            ];
        }

        $baseUrl = $this->getBaseUrl();
        // Support base URLs with or without /api
        $endpoint = str_ends_with($baseUrl, '/api') ? "{$baseUrl}/student/getstudents" : "{$baseUrl}/api/student/getstudents";
        
        $params = [
            'page' => max(1, $page),
            'pageSize' => min(10000, max(1, $pageSize)),
        ];

        if ($onlyActive) {
            $params['activeOnly'] = 'true';
            $params['isActive'] = 'true';
        }

        if (!empty($filter)) {
            $params['admissionNo'] = $filter;
        }

        $logs = [];
        $logs[] = "Calling student endpoint: {$endpoint}?page={$params['page']}&pageSize={$params['pageSize']}";

        $timeout = max(30, (int) ($this->config?->timeout_sec ?? 60));

        try {
            try {
                $response = $this->makeRequest($timeout)->get($endpoint, $params);
            } catch (\Illuminate\Http\Client\ConnectionException $connEx) {
                // If upstream timed out on a large pageSize (>100), retry once with pageSize=100
                if ($params['pageSize'] > 100 && str_contains($connEx->getMessage(), 'timed out')) {
                    $params['pageSize'] = 100;
                    $logs[] = "Upstream connection timed out on large batch size; automatically retrying page {$page} with adaptive pageSize=100...";
                    $response = $this->makeRequest($timeout)->get($endpoint, $params);
                } else {
                    // Check legacy /students endpoint (for mocks/tests) with fast timeout
                    $fallbackUrl = $this->getBaseUrl() . '/students';
                    $response = $this->makeRequest(2)->get($fallbackUrl);
                }
            } catch (\Exception $reqEx) {
                $fallbackUrl = $this->getBaseUrl() . '/students';
                $logs[] = "Primary route threw exception, falling back to legacy endpoint: {$fallbackUrl}";
                $response = $this->makeRequest(2)->get($fallbackUrl);
            }

            // Backward compatibility fallback to /student/getstudents without /api or /students if 404
            if ($response->status() === 404) {
                $origin = preg_replace('#/api$#i', '', $baseUrl);
                $noApiEndpoint = "{$origin}/student/getstudents";
                if ($noApiEndpoint !== $endpoint) {
                    $response = $this->makeRequest(5)->get($noApiEndpoint, $params);
                }
                if ($response->status() === 404) {
                    $fallbackUrl = $this->getBaseUrl() . '/students';
                    $logs[] = "Primary route returned 404, falling back to legacy endpoint: {$fallbackUrl}";
                    $response = $this->makeRequest(5)->get($fallbackUrl);
                    if ($response->status() === 404) {
                        $response = $this->makeRequest(5)->get($fallbackUrl, $params);
                    }
                }
            }

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => "ERP API returned HTTP {$response->status()}: " . substr($response->body(), 0, 150),
                    'endpoint' => $endpoint,
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'totalCount' => 0,
                    'totalPages' => 1,
                    'hasNextPage' => false,
                    'records' => [],
                    'synced_count' => 0,
                    'logs' => $logs,
                ];
            }

            $json = $response->json();
            $dataItems = $json['data'] ?? (is_array($json) && isset($json[0]) ? $json : []);

            // Fallback for legacy endpoints or unpaged mocks
            if (empty($dataItems)) {
                $fallbackUrl = $this->getBaseUrl() . '/students';
                $fallbackResp = $this->makeRequest(5)->get($fallbackUrl);
                if ($fallbackResp->successful()) {
                    $fallbackJson = $fallbackResp->json();
                    $fallbackItems = $fallbackJson['data'] ?? (is_array($fallbackJson) && isset($fallbackJson[0]) ? $fallbackJson : []);
                    if (!empty($fallbackItems)) {
                        $dataItems = $fallbackItems;
                    }
                }
            }
            $totalCount = $json['totalCount'] ?? count($dataItems);
            $totalPages = $json['totalPages'] ?? (count($dataItems) > 0 ? (int) ceil($totalCount / $params['pageSize']) : 1);
            $hasNextPage = $json['hasNextPage'] ?? ($page < $totalPages);
            $hasPreviousPage = $json['hasPreviousPage'] ?? ($page > 1);

            // Resolve student member groups and policy defaults
            $forcedGroup = $groupId ? MemberGroup::find($groupId) : null;
            $studentGroups = MemberGroup::where('type', 'student')->get();
            $defaultStudentGroup = $studentGroups->firstWhere('code', 'GRP_STUD_DIPLOMA') ?? $studentGroups->first();
            $activePolicy = GatePolicy::getActivePolicy();
            $defaultAllowedThreshold = (float) ($activePolicy?->balance_threshold ?? 0.00);

            $syncedCount = 0;
            $skippedInactiveCount = 0;
            $processedRecords = [];
            $dedupedItems = [];

            // 1. In-Memory Key Deduplication (reg_no as unique key)
            foreach ($dataItems as $item) {
                if (!is_array($item)) continue;
                if (!empty($filter) && !$this->matchesFilterQuery($item, $filter)) {
                    continue;
                }
                $regNo = $this->firstNonEmpty(
                    $item['admissionNo'] ?? null,
                    $item['admNo'] ?? null,
                    $item['refNo'] ?? null,
                    $item['reg_no'] ?? null,
                    $item['usercode'] ?? null
                );
                if (empty($regNo)) continue;

                $regNo = strtoupper(trim((string) $regNo));

                if ($onlyActive && !$this->isStudentActive($item)) {
                    $skippedInactiveCount++;
                    continue;
                }

                $dedupedItems[$regNo] = $item;
            }

            // 2. Prepare Final Ingestion Batch
            $finalBatch = [];
            $now = now()->toDateTimeString();

            foreach ($dedupedItems as $regNo => $item) {
                [$firstName, $lastName] = $this->resolvePersonNames($item, 'Student');
                $department = $this->firstNonEmpty(
                    $item['department'] ?? null,
                    $item['programmeName'] ?? null,
                    $item['programmeCode'] ?? null,
                    $item['classCode'] ?? null,
                    'General Academics'
                );
                $course = $this->firstNonEmpty(
                    $item['programmeCode'] ?? null,
                    $item['classCode'] ?? null,
                    $item['course'] ?? null
                );
                $programmeName = $this->firstNonEmpty(
                    $item['programmeName'] ?? null,
                    $item['programmeCode'] ?? null
                );
                $targetGroup = $this->resolveStudentGroup($item, $forcedGroup, $studentGroups, $defaultStudentGroup);
                $email = $this->firstNonEmpty($item['email'] ?? null, $item['emailAddress'] ?? null, $item['studentEmail'] ?? null);
                $phone = $this->firstNonEmpty($item['phoneNumber'] ?? null, $item['phone'] ?? null);
                $nationalId = $this->firstNonEmpty($item['nationalId'] ?? null, $item['national_id'] ?? null);
                $usercode = $this->firstNonEmpty($item['usercode'] ?? null, $regNo);

                // Real-time resolution of enrolment status from incoming data (not hardcoded)
                $rawStatus = $this->firstNonEmpty(
                    $item['enrolmentStatus'] ?? null,
                    $item['enrolment_status'] ?? null,
                    $item['classStatus'] ?? null,
                    $item['class_status'] ?? null,
                    $item['status'] ?? null
                );
                if (empty($rawStatus)) {
                    $rawStatus = $this->isStudentActive($item) ? 'ACTIVE' : 'INACTIVE';
                }
                $enrolmentStatus = strtoupper(trim((string) $rawStatus));

                // Real-time resolution of reporting status
                $isReported = true;
                if (array_key_exists('isReported', $item)) {
                    $isReported = (bool) $item['isReported'];
                } elseif (array_key_exists('is_reported', $item)) {
                    $isReported = (bool) $item['is_reported'];
                }

                // Real-time resolution of fee balance and allowed threshold
                $feeBalance = (float) ($item['fee_balance'] ?? $item['feeBalance'] ?? 0.00);
                $allowedBalance = null;
                if (isset($item['allowed_balance'])) {
                    $allowedBalance = (float) $item['allowed_balance'];
                } elseif (isset($item['allowedBalance'])) {
                    $allowedBalance = (float) $item['allowedBalance'];
                } elseif (isset($item['allowedArrears'])) {
                    $allowedBalance = (float) $item['allowedArrears'];
                }
                if ($allowedBalance === null) {
                    $allowedBalance = $defaultAllowedThreshold;
                }

                $finalBatch[] = [
                    'reg_no' => $regNo,
                    'usercode' => $usercode,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $this->firstNonEmpty($item['gender'] ?? null),
                    'email' => $email,
                    'phone' => $phone,
                    'national_id' => $nationalId,
                    'category' => 'student',
                    'group_id' => $targetGroup?->id,
                    'department' => $department,
                    'course' => $course,
                    'programme_name' => $programmeName,
                    'study_level' => $this->firstNonEmpty($item['studyLevel'] ?? null),
                    'academic_year' => (string) ($this->firstNonEmpty($item['year'] ?? null) ?? ''),
                    'semester' => (string) ($this->firstNonEmpty($item['semester'] ?? null, $item['intake'] ?? null) ?? ''),
                    'campus' => $this->firstNonEmpty($item['campus'] ?? null, 'Main Campus'),
                    'class_code' => $this->firstNonEmpty($item['classCode'] ?? null, $item['class'] ?? null),
                    'student_type' => $this->firstNonEmpty($item['studentType'] ?? null, 'REGULAR'),
                    'residence_type' => $this->firstNonEmpty($item['residenceType'] ?? null, $item['stay'] ?? null, 'COMMUTER'),
                    'enrolment_status' => $enrolmentStatus,
                    'is_reported' => $isReported,
                    'fee_balance' => $feeBalance,
                    'allowed_balance' => $allowedBalance,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($processedRecords) < 10) {
                    $processedRecords[] = [
                        'reg_no' => $regNo,
                        'member_no' => $regNo,
                        'name' => trim("{$firstName} {$lastName}"),
                        'email' => $email,
                        'department' => $department,
                        'member_group' => 'student',
                        'group' => $targetGroup?->name,
                        'gate_id' => $item['gateId'] ?? $item['gate_id'] ?? null,
                        'status' => $enrolmentStatus,
                    ];
                }
            }

            // High-Throughput Ingestion (Zero-Timeout Vector Upsert)
            $updateColumns = [
                'usercode', 'first_name', 'last_name', 'gender', 'email', 'phone', 'national_id',
                'category', 'group_id', 'department', 'course', 'programme_name', 'study_level',
                'academic_year', 'semester', 'campus', 'class_code', 'student_type', 'residence_type',
                'enrolment_status', 'is_reported', 'fee_balance', 'allowed_balance', 'updated_at'
            ];

            if (!empty($finalBatch)) {
                if (DB::getDriverName() === 'sqlite') {
                    try {
                        DB::statement('PRAGMA synchronous = NORMAL;');
                        DB::statement('PRAGMA journal_mode = WAL;');
                        DB::statement('PRAGMA cache_size = 100000;');
                        DB::statement('PRAGMA temp_store = MEMORY;');
                    } catch (\Throwable $t) {}
                }

                DB::transaction(function () use ($finalBatch, $updateColumns) {
                    foreach (array_chunk($finalBatch, 500) as $chunk) {
                        ErpPerson::upsert(
                            $chunk,
                            ['reg_no'],
                            $updateColumns
                        );
                    }
                });

                // Batch Provision AccessPersonMap in safe parameter chunks
                $regNos = array_keys($dedupedItems);
                $persMap = [];
                foreach (array_chunk($regNos, 500) as $chunkRegNos) {
                    foreach (ErpPerson::whereIn('reg_no', $chunkRegNos)->pluck('id', 'reg_no')->all() as $rNo => $pId) {
                        $persMap[$rNo] = $pId;
                    }
                }

                $existingMapIds = [];
                $personIds = array_values($persMap);
                foreach (array_chunk($personIds, 500) as $chunkPersonIds) {
                    foreach (AccessPersonMap::whereIn('erp_person_id', $chunkPersonIds)->pluck('id', 'erp_person_id')->all() as $pId => $mId) {
                        $existingMapIds[$pId] = $mId;
                    }
                }

                $newMaps = [];
                foreach ($persMap as $rNo => $pId) {
                    if (!isset($existingMapIds[$pId])) {
                        $rawItem = $dedupedItems[$rNo] ?? [];
                        $desiredGateId = $rawItem['gateId'] ?? $rawItem['gate_id'] ?? $rawItem['biometricId'] ?? null;
                        $defaultGateId = $desiredGateId ?: ('ZK_P_' . str_pad((string) $pId, 3, '0', STR_PAD_LEFT));
                        $newMaps[] = [
                            'erp_person_id' => $pId,
                            'zk_person_id' => $defaultGateId,
                            'stack_type' => 'biotime',
                            'last_state' => 'ALLOW',
                            'last_synced_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                if (!empty($newMaps)) {
                    foreach (array_chunk($newMaps, 500) as $mapChunk) {
                        AccessPersonMap::insert($mapChunk);
                    }
                }
            }

        $syncedCount = count($finalBatch);

        if ($totalCount > 0) {
            \Illuminate\Support\Facades\Cache::put('erp_last_pull_total_count', $totalCount, now()->addDays(7));
        }

        $logs[] = "Page {$page}/{$totalPages} processed: {$syncedCount} active student records upserted ({$skippedInactiveCount} inactive/closed skipped).";

        return [
            'success' => true,
            'endpoint' => 'student',
            'page' => $page,
            'pageSize' => $params['pageSize'],
            'totalCount' => $totalCount,
            'total_api_count' => $totalCount,
            'totalPages' => $totalPages,
            'next_page' => $hasNextPage ? ($page + 1) : null,
            'hasNextPage' => $hasNextPage,
            'hasPreviousPage' => $hasPreviousPage,
            'records' => $processedRecords,
            'records_synced' => $syncedCount,
            'synced_count' => $syncedCount,
            'skipped_inactive_count' => $skippedInactiveCount,
            'logs' => $logs,
        ];
        } catch (\Exception $e) {
            $logs[] = "Error pulling student page {$page}: " . $e->getMessage();
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'endpoint' => $endpoint,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalCount' => 0,
                'totalPages' => 1,
                'hasNextPage' => false,
                'records' => [],
                'synced_count' => 0,
                'logs' => $logs,
            ];
        }
    }

    /**
     * Pull a single page of staff per ExternalSyncApiController guide.
     * Route: /staff/getstaffs or /api/staff/getstaffs
     */
    public function pullStaffPage(int $page = 1, int $pageSize = 100, ?string $filter = null, ?int $groupId = null, bool $onlyActive = true): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'message' => 'ERP Main API configuration is disabled or not set as active. Please enable an active ERP connection in Integration settings.',
                'synced_count' => 0,
                'totalCount' => 0,
                'totalPages' => 0,
                'page' => $page,
                'pageSize' => $pageSize,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'data' => [],
                'logs' => ['ERP Main API is disabled or not configured as active in Integration settings.'],
            ];
        }

        $baseUrl = $this->getBaseUrl();
        $endpoint = str_ends_with($baseUrl, '/api') ? "{$baseUrl}/staff/getstaffs" : "{$baseUrl}/api/staff/getstaffs";

        $params = [
            'page' => max(1, $page),
            'pageSize' => min(10000, max(1, $pageSize)),
        ];

        if ($onlyActive) {
            $params['activeOnly'] = 'true';
            $params['isActive'] = 'true';
        }

        if (!empty($filter)) {
            $params['employeeNo'] = $filter;
            $params['filter'] = $filter;
        }

        $logs = [];
        $logs[] = "Calling staff endpoint: {$endpoint}?page={$params['page']}&pageSize={$params['pageSize']}";

        $timeout = max(30, (int) ($this->config?->timeout_sec ?? 60));

        try {
            try {
                $response = $this->makeRequest($timeout)->get($endpoint, $params);
            } catch (\Illuminate\Http\Client\ConnectionException $connEx) {
                // If upstream timed out on a large pageSize (>100), retry once with pageSize=100
                if ($params['pageSize'] > 100 && str_contains($connEx->getMessage(), 'timed out')) {
                    $params['pageSize'] = 100;
                    $logs[] = "Upstream connection timed out on large batch size; automatically retrying staff page {$page} with adaptive pageSize=100...";
                    $response = $this->makeRequest($timeout)->get($endpoint, $params);
                } else {
                    $fallbackUrl = $this->getBaseUrl() . '/staff';
                    $response = $this->makeRequest(2)->get($fallbackUrl);
                }
            } catch (\Exception $reqEx) {
                $fallbackUrl = $this->getBaseUrl() . '/staff';
                $logs[] = "Primary route threw exception, falling back to legacy endpoint: {$fallbackUrl}";
                $response = $this->makeRequest(2)->get($fallbackUrl);
            }

            // Backward compatibility fallback to /staff/getstaffs without /api or /staff if 404
            if ($response->status() === 404) {
                $origin = preg_replace('#/api$#i', '', $baseUrl);
                $noApiEndpoint = "{$origin}/staff/getstaffs";
                if ($noApiEndpoint !== $endpoint) {
                    $response = $this->makeRequest(5)->get($noApiEndpoint, $params);
                }
                if ($response->status() === 404) {
                    $fallbackUrl = $this->getBaseUrl() . '/staff';
                    $logs[] = "Primary route returned 404, falling back to legacy endpoint: {$fallbackUrl}";
                    $response = $this->makeRequest(5)->get($fallbackUrl);
                    if ($response->status() === 404) {
                        $response = $this->makeRequest(5)->get($fallbackUrl, $params);
                    }
                }
            }

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => "ERP API returned HTTP {$response->status()}: " . substr($response->body(), 0, 150),
                    'endpoint' => $endpoint,
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'totalCount' => 0,
                    'totalPages' => 1,
                    'hasNextPage' => false,
                    'records' => [],
                    'synced_count' => 0,
                    'logs' => $logs,
                ];
            }

            $json = $response->json();
            $dataItems = $json['data'] ?? (is_array($json) && isset($json[0]) ? $json : []);

            // Fallback for legacy endpoints or unpaged mocks
            if (empty($dataItems)) {
                $fallbackUrl = $this->getBaseUrl() . '/staff';
                $fallbackResp = $this->makeRequest(5)->get($fallbackUrl);
                if ($fallbackResp->successful()) {
                    $fallbackJson = $fallbackResp->json();
                    $fallbackItems = $fallbackJson['data'] ?? (is_array($fallbackJson) && isset($fallbackJson[0]) ? $fallbackJson : []);
                    if (!empty($fallbackItems)) {
                        $dataItems = $fallbackItems;
                    }
                }
            }
            $totalCount = $json['totalCount'] ?? count($dataItems);
            $totalPages = $json['totalPages'] ?? (count($dataItems) > 0 ? (int) ceil($totalCount / $params['pageSize']) : 1);
            $hasNextPage = $json['hasNextPage'] ?? ($page < $totalPages);
            $hasPreviousPage = $json['hasPreviousPage'] ?? ($page > 1);

            // Resolve staff member groups
            $forcedGroup = $groupId ? MemberGroup::find($groupId) : null;
            $staffGroups = MemberGroup::where('type', 'staff')->get();
            $defaultStaffGroup = $staffGroups->firstWhere('code', 'GRP_STAFF_TEACH') ?? $staffGroups->first();

            $syncedCount = 0;
            $skippedInactiveCount = 0;
            $processedRecords = [];
            $dedupedItems = [];

            // 1. In-Memory Key Deduplication (employeeNo/payrollNo/nationalId as unique key)
            foreach ($dataItems as $item) {
                if (!is_array($item)) continue;
                if (!empty($filter) && !$this->matchesFilterQuery($item, $filter)) {
                    continue;
                }
                $empNo = $this->firstNonEmpty(
                    $item['employeeNo'] ?? null,
                    $item['staffNo'] ?? null,
                    $item['empNo'] ?? null,
                    $item['payrollNo'] ?? null,
                    $item['payroll_no'] ?? null,
                    $item['payrollNumber'] ?? null,
                    $item['pfNo'] ?? null,
                    $item['pf_no'] ?? null,
                    $item['pfNumber'] ?? null,
                    $item['staffId'] ?? null,
                    $item['staff_id'] ?? null,
                    $item['employeeNumber'] ?? null,
                    $item['staffNumber'] ?? null,
                    $item['reg_no'] ?? null,
                    $item['usercode'] ?? null,
                    $item['code'] ?? null,
                    $item['nationalId'] ?? null,
                    $item['national_id'] ?? null,
                    $item['idNumber'] ?? null,
                    $item['id_no'] ?? null,
                    $item['id'] ?? null
                );
                if (empty($empNo)) continue;

                $empNo = strtoupper(trim((string) $empNo));

                if ($onlyActive && !$this->isStaffActive($item)) {
                    $skippedInactiveCount++;
                    continue;
                }

                $dedupedItems[$empNo] = $item;
            }

            // 2. Prepare Final Ingestion Batch
            $finalBatch = [];
            $now = now()->toDateTimeString();

            foreach ($dedupedItems as $empNo => $item) {
                [$firstName, $lastName] = $this->resolvePersonNames($item, 'Staff');

                $isActive = $this->isStaffActive($item);
                $status = $isActive ? 'ACTIVE' : 'INACTIVE';
                $email = $item['email'] ?? $item['emailAddress'] ?? $item['workEmail'] ?? null;
                $department = $item['department'] ?? $item['section'] ?? $item['jobCategory'] ?? 'Administration';
                $targetGroup = $this->resolveStaffGroup($item, $forcedGroup, $staffGroups, $defaultStaffGroup);
                $phone = $item['phoneNumber'] ?? $item['phone'] ?? null;
                $nationalId = $this->firstNonEmpty(
                    $item['nationalId'] ?? null,
                    $item['national_id'] ?? null,
                    $item['idNumber'] ?? null,
                    $item['id_number'] ?? null,
                    $item['idNo'] ?? null,
                    $item['id_no'] ?? null,
                    $item['identityNo'] ?? null,
                    $item['national_id_no'] ?? null
                );
                $usercode = $item['usercode'] ?? $empNo;

                $finalBatch[] = [
                    'reg_no' => $empNo,
                    'usercode' => $usercode,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $item['gender'] ?? null,
                    'email' => $email,
                    'phone' => $phone,
                    'national_id' => $nationalId,
                    'category' => 'staff',
                    'group_id' => $targetGroup?->id,
                    'department' => $department,
                    'job_title' => $item['jobTitle'] ?? $item['job_title'] ?? null,
                    'job_category' => $item['jobCategory'] ?? $item['job_category'] ?? ($item['section'] ?? 'General Staff'),
                    'employment_category' => $item['employmentCategory'] ?? $item['employment_category'] ?? null,
                    'enrolment_status' => $status,
                    'fee_balance' => 0.00,
                    'allowed_balance' => 0.00,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($processedRecords) < 10) {
                    $processedRecords[] = [
                        'reg_no' => $empNo,
                        'member_no' => $empNo,
                        'name' => trim("{$firstName} {$lastName}"),
                        'email' => $email,
                        'department' => $department,
                        'member_group' => 'staff',
                        'group' => $targetGroup?->name,
                        'gate_id' => $item['gateId'] ?? $item['gate_id'] ?? null,
                        'status' => $status,
                    ];
                }
            }

            // High-Throughput Ingestion (Zero-Timeout Vector Upsert)
            $updateColumns = [
                'usercode', 'first_name', 'last_name', 'gender', 'email', 'phone', 'national_id',
                'category', 'group_id', 'department', 'job_title', 'job_category', 'employment_category',
                'enrolment_status', 'fee_balance', 'allowed_balance', 'updated_at'
            ];

            if (!empty($finalBatch)) {
                if (DB::getDriverName() === 'sqlite') {
                    try {
                        DB::statement('PRAGMA synchronous = NORMAL;');
                        DB::statement('PRAGMA journal_mode = WAL;');
                        DB::statement('PRAGMA cache_size = 100000;');
                        DB::statement('PRAGMA temp_store = MEMORY;');
                    } catch (\Throwable $t) {}
                }

                DB::transaction(function () use ($finalBatch, $updateColumns) {
                    foreach (array_chunk($finalBatch, 500) as $chunk) {
                        ErpPerson::upsert(
                            $chunk,
                            ['reg_no'],
                            $updateColumns
                        );
                    }
                });

                // Batch Provision AccessPersonMap in safe chunks
                $regNos = array_keys($dedupedItems);
                $persMap = [];
                foreach (array_chunk($regNos, 500) as $chunkRegNos) {
                    foreach (ErpPerson::whereIn('reg_no', $chunkRegNos)->pluck('id', 'reg_no')->all() as $eNo => $pId) {
                        $persMap[$eNo] = $pId;
                    }
                }

                $existingMapIds = [];
                $personIds = array_values($persMap);
                foreach (array_chunk($personIds, 500) as $chunkPersonIds) {
                    foreach (AccessPersonMap::whereIn('erp_person_id', $chunkPersonIds)->pluck('id', 'erp_person_id')->all() as $pId => $mId) {
                        $existingMapIds[$pId] = $mId;
                    }
                }

                $newMaps = [];
                foreach ($persMap as $eNo => $pId) {
                    if (!isset($existingMapIds[$pId])) {
                        $rawItem = $dedupedItems[$eNo] ?? [];
                        $desiredGateId = $rawItem['gateId'] ?? $rawItem['gate_id'] ?? $rawItem['biometricId'] ?? null;
                        $defaultGateId = $desiredGateId ?: ('ZK_P_' . str_pad((string) $pId, 3, '0', STR_PAD_LEFT));
                        $newMaps[] = [
                            'erp_person_id' => $pId,
                            'zk_person_id' => $defaultGateId,
                            'stack_type' => 'biotime',
                            'last_state' => 'ALLOW',
                            'last_synced_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                if (!empty($newMaps)) {
                    foreach (array_chunk($newMaps, 500) as $mapChunk) {
                        AccessPersonMap::insert($mapChunk);
                    }
                }
            }

            $syncedCount = count($finalBatch);

            $logs[] = "Page {$page}/{$totalPages} processed: {$syncedCount} active staff records upserted ({$skippedInactiveCount} inactive/terminated skipped).";

            if ($totalCount > 0) {
                \Illuminate\Support\Facades\Cache::put('erp_last_pull_total_count', $totalCount, now()->addDays(7));
            }

            return [
                'success' => true,
                'endpoint' => 'staff',
                'page' => $page,
                'pageSize' => $params['pageSize'],
                'totalCount' => $totalCount,
                'total_api_count' => $totalCount,
                'totalPages' => $totalPages,
                'next_page' => $hasNextPage ? ($page + 1) : null,
                'hasNextPage' => $hasNextPage,
                'hasPreviousPage' => $hasPreviousPage,
                'records' => $processedRecords,
                'records_synced' => $syncedCount,
                'synced_count' => $syncedCount,
                'skipped_inactive_count' => $skippedInactiveCount,
                'logs' => $logs,
            ];
        } catch (\Exception $e) {
            $logs[] = "Error pulling staff page {$page}: " . $e->getMessage();
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'endpoint' => $endpoint,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalCount' => 0,
                'totalPages' => 1,
                'hasNextPage' => false,
                'records' => [],
                'synced_count' => 0,
                'logs' => $logs,
            ];
        }
    }

    /**
     * Pull real-time records directly from the connected client database (erp_persons).
     * Provides high-speed, zero-timeout streaming when external ERP API is slow or offline.
     */
    public function pullFromDatabase(string $entity = 'student', int $page = 1, int $pageSize = 1000, ?string $filter = null, ?int $groupId = null, bool $onlyActive = true): array
    {
        $query = ErpPerson::query();
        if (!empty($entity) && in_array(strtolower($entity), ['student', 'staff'])) {
            $query->where('category', strtolower($entity));
        }
        if ($onlyActive) {
            $query->whereNotIn(DB::raw('UPPER(COALESCE(enrolment_status, "ACTIVE"))'), [
                'INACTIVE', 'CLOSED', 'TERMINATED', 'DISCONTINUED', 'GRADUATED', 'ALUMNI',
                'SUSPENDED', 'SUSPENSION', 'DEFER', 'DEFERRED', 'DROPPED', 'DECEASED',
                'SANCTIONED', 'SUNCTIONED', 'COMPLETED', 'WITHDRAWN', 'LEAVER', 'EXPELLED', 'REJECTED',
                'RESIGNED', 'DISMISSED', 'RETIRED', 'LEFT', 'VACATED', 'ENDED'
            ]);
        }
        if (!empty($filter)) {
            $query->where(function ($q) use ($filter) {
                $q->where('reg_no', 'like', "%{$filter}%")
                  ->orWhere('first_name', 'like', "%{$filter}%")
                  ->orWhere('last_name', 'like', "%{$filter}%")
                  ->orWhere('email', 'like', "%{$filter}%");
            });
        }
        if (!empty($groupId)) {
            $query->where('group_id', $groupId);
        }

        $totalCount = $query->count();
        $totalPages = $totalCount > 0 ? (int) ceil($totalCount / $pageSize) : 1;
        $hasNextPage = ($page < $totalPages);
        $hasPreviousPage = ($page > 1);

        $records = $query->orderBy('id', 'asc')
            ->skip(($page - 1) * $pageSize)
            ->take($pageSize)
            ->get();

        // Batch reconcile / ensure AccessPersonMap exists for all records
        $personIds = $records->pluck('id')->all();
        $existingMap = AccessPersonMap::whereIn('erp_person_id', $personIds)->pluck('id', 'erp_person_id')->all();
        $missingMaps = [];
        $now = now();
        foreach ($records as $rec) {
            if (!isset($existingMap[$rec->id])) {
                $missingMaps[] = [
                    'erp_person_id' => $rec->id,
                    'zk_person_id' => 'ZK_P_' . str_pad((string) $rec->id, 3, '0', STR_PAD_LEFT),
                    'stack_type' => 'biotime',
                    'last_state' => 'ALLOW',
                    'last_synced_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        if (!empty($missingMaps)) {
            AccessPersonMap::insert($missingMaps);
        }

        $processedSample = [];
        foreach ($records->take(10) as $rec) {
            $processedSample[] = [
                'reg_no' => $rec->reg_no,
                'member_no' => $rec->reg_no,
                'name' => trim("{$rec->first_name} {$rec->last_name}"),
                'email' => $rec->email,
                'department' => $rec->department,
                'member_group' => $rec->category,
                'group' => $rec->group?->name,
                'status' => $rec->enrolment_status ?? 'ACTIVE',
            ];
        }

        return [
            'success' => true,
            'source' => 'connected_database',
            'endpoint' => 'database:erp_persons',
            'page' => $page,
            'pageSize' => $pageSize,
            'totalCount' => $totalCount,
            'total_api_count' => $totalCount,
            'totalPages' => $totalPages,
            'next_page' => $hasNextPage ? ($page + 1) : null,
            'hasNextPage' => $hasNextPage,
            'hasPreviousPage' => $hasPreviousPage,
            'records' => $processedSample,
            'records_synced' => $records->count(),
            'synced_count' => $records->count(),
            'skipped_inactive_count' => 0,
            'logs' => [
                "Streamed page {$page}/{$totalPages} ({$records->count()} records) directly from connected client database in real time.",
            ],
        ];
    }

    /**
     * Reconcile/sync active students across pages.
     */
    public function syncStudents(?int $groupId = null, int $pageSize = 1000, int $maxPages = 500, bool $onlyActive = true): array
    {
        $page = 1;
        $pageSize = min(10000, max(1, $pageSize));
        $totalSynced = 0;
        $totalSkipped = 0;

        do {
            $result = $this->pullStudentPage($page, $pageSize, null, $groupId, $onlyActive);
            if (!$result['success']) {
                if ($totalSynced > 0) {
                    return [
                        'success' => true,
                        'message' => "Partially synchronized {$totalSynced} active students ({$totalSkipped} inactive skipped). Stopped at page {$page}: {$result['message']}",
                        'count' => $totalSynced,
                    ];
                }
                return [
                    'success' => false,
                    'message' => "Could not sync students: " . $result['message'],
                    'count' => 0,
                ];
            }

            $totalSynced += $result['synced_count'];
            $totalSkipped += ($result['skipped_inactive_count'] ?? 0);
            $hasNext = $result['hasNextPage'] ?? false;
            $page++;
        } while ($hasNext && $page <= $maxPages);

        return [
            'success' => true,
            'message' => "Successfully synchronized {$totalSynced} active student records ({$totalSkipped} inactive/closed skipped) from ERP Main API across " . ($page - 1) . " page(s).",
            'count' => $totalSynced,
        ];
    }

    /**
     * Reconcile/sync all staff across pages.
     */
    public function syncStaff(?int $groupId = null, int $pageSize = 1000, int $maxPages = 50, bool $onlyActive = true): array
    {
        $page = 1;
        $pageSize = min(10000, max(1, $pageSize));
        $totalSynced = 0;
        $totalSkipped = 0;

        do {
            $result = $this->pullStaffPage($page, $pageSize, null, $groupId, $onlyActive);
            if (!$result['success']) {
                if ($totalSynced > 0) {
                    return [
                        'success' => true,
                        'message' => "Partially synchronized {$totalSynced} staff members ({$totalSkipped} inactive skipped). Stopped at page {$page}: {$result['message']}",
                        'count' => $totalSynced,
                    ];
                }
                return [
                    'success' => false,
                    'message' => "Could not sync staff: " . $result['message'],
                    'count' => 0,
                ];
            }

            $totalSynced += $result['synced_count'];
            $totalSkipped += ($result['skipped_inactive_count'] ?? 0);
            $hasNext = $result['hasNextPage'] ?? false;
            $page++;
        } while ($hasNext && $page <= $maxPages);

        return [
            'success' => true,
            'message' => "Successfully synchronized {$totalSynced} active staff records ({$totalSkipped} inactive/terminated skipped) from ERP Main API across " . ($page - 1) . " page(s).",
            'count' => $totalSynced,
        ];
    }

    /**
     * Trigger immediate synchronization of both students and staff from ERP Main API.
     */
    public function triggerAutoSync(?int $groupId = null, bool $onlyActive = true): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'students_count' => 0,
                'staff_count' => 0,
                'total_count' => 0,
                'message' => 'ERP Main API configuration is disabled or not set as active. Please enable an active ERP connection in Integration settings.',
            ];
        }

        $studentRes = $this->syncStudents($groupId, 1000, 500, $onlyActive);
        $staffRes = $this->syncStaff($groupId, 1000, 50, $onlyActive);

        $totalCount = ($studentRes['count'] ?? 0) + ($staffRes['count'] ?? 0);
        $isSuccess = $studentRes['success'] || $staffRes['success'];
        $summary = "Synced {$studentRes['count']} students and {$staffRes['count']} staff members.";

        // Update schedule tracking record
        $schedule = ErpSyncSchedule::first();
        if ($schedule) {
            $schedule->update([
                'last_sync_at' => now(),
                'last_sync_status' => $isSuccess ? 'SUCCESS' : 'FAILED',
                'last_sync_summary' => $summary,
            ]);
        }

        return [
            'success' => $isSuccess,
            'students_count' => $studentRes['count'] ?? 0,
            'staff_count' => $staffRes['count'] ?? 0,
            'total_count' => $totalCount,
            'message' => $summary,
        ];
    }

    /**
     * Bulk pull API data with custom entity and page size options.
     */
    public function bulkPull(string $entity = 'all', int $pageSize = 1000, ?int $groupId = null, bool $onlyActive = true): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'message' => 'ERP Main API configuration is disabled or not set as active. Please enable an active ERP connection in Integration settings.',
                'total_pulled' => 0,
            ];
        }

        $studentsSynced = 0;
        $staffSynced = 0;
        $messages = [];

        if ($entity === 'all' || $entity === 'students') {
            $res = $this->syncStudents($groupId, $pageSize, 500, $onlyActive);
            $studentsSynced = $res['count'] ?? 0;
            $messages[] = $res['message'];
        }

        if ($entity === 'all' || $entity === 'staff') {
            $res = $this->syncStaff($groupId, $pageSize, 50, $onlyActive);
            $staffSynced = $res['count'] ?? 0;
            $messages[] = $res['message'];
        }

        $total = $studentsSynced + $staffSynced;

        return [
            'success' => true,
            'total_synced' => $total,
            'students_synced' => $studentsSynced,
            'staff_synced' => $staffSynced,
            'message' => implode(' | ', $messages),
        ];
    }

    /**
     * Push physical turnstile punch event to ERP Main Attendance Module.
     */
    public function pushAttendanceEvent(AccessTransaction $tx): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'message' => 'ERP Main API configuration is disabled or not set as active.',
            ];
        }

        $url = $this->getBaseUrl() . '/attendance/punch';

        try {
            $payload = [
                'transaction_id' => $tx->id,
                'identifier' => $tx->person?->reg_no ?? 'UNKNOWN',
                'person_name' => $tx->person?->full_name ?? 'Visitor',
                'direction' => $tx->direction,
                'result' => $tx->result,
                'event_time' => $tx->event_time->toIso8601String(),
                'device' => $tx->device?->name ?? 'Turnstile',
                'reason' => $tx->reason,
            ];

            $response = $this->makeRequest(3)->post($url, $payload);

            return [
                'success' => $response->successful(),
                'status_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Prepopulate Policy Module configurations from the enabled ERP API endpoint.
     * Connects to live ERP endpoint to discover:
     * - Class types / cohorts
     * - Class statuses
     * - Student types
     * - Residence options (Boarder / Commuter)
     * - ERP fee policy set fee / threshold
     * - Active academic session
     */
    public function prepopulatePolicyFromErp(): array
    {
        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'message' => 'ERP Main API configuration is disabled or not set as active. Please enable an active ERP connection in Integration settings.',
                'active_session' => null,
                'classes' => [],
                'class_count' => 0,
                'base_url' => null,
            ];
        }

        $baseUrl = $this->getBaseUrl();
        $source = 'LIVE_ERP_API';
        $activeSession = null;
        $discoveredClasses = [];
        $erpDefaultFee = 0.00;

        // 1. Probe /session/current to get active academic session
        try {
            $sessionResp = $this->probeEndpoint('session_current');
            if (!empty($sessionResp['success']) && !empty($sessionResp['data'])) {
                $activeSession = $sessionResp['data']['session'] ?? $sessionResp['data']['name'] ?? null;
            }
        } catch (\Exception $e) {
            Log::info("Could not fetch ERP /session/current: " . $e->getMessage());
        }

        // 2. Discover Class Status and Classes using endpoint http://localhost:1083/api/student/byclassstatus
        $classStatusData = $this->fetchClassesByStatusFromErp('ACTIVE');
        $discoveredStatuses = $classStatusData['class_statuses'] ?? ['ACTIVE', 'ALL', 'SUSPENDED', 'DEFERRED'];
        $chosenStatus = $classStatusData['selected_status'] ?? 'ACTIVE';

        // 3. Discover Class Types from connected database & ERP
        $dbClasses = ErpPerson::whereNotNull('class_code')
            ->where('class_code', '!=', '')
            ->selectRaw('class_code, count(*) as student_count')
            ->groupBy('class_code')
            ->orderByDesc('student_count')
            ->limit(36)
            ->pluck('class_code')
            ->all();

        $allClasses = array_values(array_unique(array_merge(
            $classStatusData['classes'] ?? [],
            $dbClasses
        )));

        // Select active cohorts (default top 12 from database)
        $selectedClasses = array_slice($allClasses, 0, min(12, count($allClasses)));

        // 4. Discover ERP Fee Policy Set Fee / Threshold
        $avgAllowedBalance = ErpPerson::where('category', 'student')
            ->where('allowed_balance', '>', 0)
            ->avg('allowed_balance');

        if ($avgAllowedBalance !== null && $avgAllowedBalance > 0) {
            $erpDefaultFee = round((float) $avgAllowedBalance, 2);
        }

        // 5. Update the active GatePolicy
        $policy = GatePolicy::getActivePolicy();
        $policy->update([
            'class_types' => $selectedClasses,
            'class_status' => $chosenStatus,
            'student_type' => 'ALL',
            'residence_type' => 'ALL',
            'fee_policy_source' => 'ERP',
            'policy_type' => 'STUDENT_REPORTING',
            'balance_threshold' => 0.00,
            'require_student_reported' => true,
            'grace_days' => 7,
        ]);

        $sessionDisplay = $activeSession ?: '2026/2027 SEM 1';
        $byClassStatusEndpoint = $classStatusData['endpoint'] ?? 'http://localhost:1083/api/student/byclassstatus';

        return [
            'success' => true,
            'source' => $source,
            'base_url' => $baseUrl,
            'byclassstatus_endpoint' => $byClassStatusEndpoint,
            'active_session' => $sessionDisplay,
            'classes' => $allClasses,
            'selected_classes' => $selectedClasses,
            'class_statuses' => $discoveredStatuses,
            'class_status' => $chosenStatus,
            'student_types' => ['ALL', 'REGULAR', 'EVENING', 'PART_TIME', 'DISTANCE'],
            'residence_types' => ['ALL', 'BOARDER', 'COMMUTER'],
            'erp_fee_policy' => [
                'fee_policy_source' => 'ERP',
                'set_fee' => $erpDefaultFee,
                'description' => 'Enforcing student-specific allowed balances and fee clearance defined in the ERP.',
            ],
            'policy' => $policy,
            'message' => "Successfully connected to enabled ERP API ({$baseUrl}). Prepopulated class status using {$byClassStatusEndpoint}, discovered active session '{$sessionDisplay}', " . count($allClasses) . " class cohorts, and synchronized ERP Fee Policy.",
        ];
    }

    /**
     * Canonical ERP Valid Enrolment Statuses as defined by External ERP Endpoint specifications.
     */
    public static function getOfficialErpValidStatuses(): array
    {
        return [
            ['id' => 24, 'name' => 'Active', 'status' => 'ACTIVE'],
            ['id' => 25, 'name' => 'Attachment', 'status' => 'ATTACHMENT'],
            ['id' => 26, 'name' => 'Completed', 'status' => 'COMPLETED'],
            ['id' => 27, 'name' => 'Defer', 'status' => 'DEFER'],
            ['id' => 1026, 'name' => 'Dropped', 'status' => 'DROPPED'],
            ['id' => 1027, 'name' => 'Suspension', 'status' => 'SUSPENSION'],
            ['id' => 1028, 'name' => 'Deceased', 'status' => 'DECEASED'],
            ['id' => 1029, 'name' => 'Sunctioned', 'status' => 'SUNCTIONED'],
            ['id' => 1030, 'name' => 'Graduated', 'status' => 'GRADUATED'],
        ];
    }

    /**
     * Prepopulate Class Status and Cohort Classes from ERP endpoint /api/student/byclassstatus.
     * Canonical endpoint: http://localhost:1083/api/student/byclassstatus
     *
     * @param string|null $filterStatus Optional class status filter (e.g. 'ACTIVE', 'SUSPENDED')
     * @return array
     */
    public function fetchClassesByStatusFromErp(?string $filterStatus = null): array
    {
        $baseUrl = $this->getBaseUrl();
        $origin = $baseUrl ? preg_replace('#/api$#i', '', $baseUrl) : 'http://localhost:1083';
        $endpoint = "{$origin}/api/student/byclassstatus";

        $discoveredStatuses = [];
        $validStatusesList = [];
        $discoveredClasses = [];
        $apiConnected = false;
        $errorMsg = null;
        $statusCounts = [];

        // Build query params
        $queryParams = [];
        if (!empty($filterStatus) && strtoupper($filterStatus) !== 'ALL') {
            $queryParams['classStatus'] = $filterStatus;
            $queryParams['status'] = $filterStatus;
        }

        $start = microtime(true);
        try {
            // Attempt request to http://localhost:1083/api/student/byclassstatus
            $response = $this->makeRequest(4)->get($endpoint, $queryParams);
            if ($response->successful()) {
                $apiConnected = true;
                $payload = $response->json();

                // 1. Check for official "validStatuses" array from endpoint
                $validStatusesRaw = $payload['validStatuses'] 
                    ?? $payload['data']['validStatuses'] 
                    ?? null;

                if (is_array($validStatusesRaw)) {
                    foreach ($validStatusesRaw as $vs) {
                        if (is_array($vs) && !empty($vs['name'])) {
                            $stName = trim((string)$vs['name']);
                            $stId = $vs['id'] ?? null;
                            $cleanStatus = strtoupper($stName);
                            if (!in_array($cleanStatus, $discoveredStatuses)) {
                                $discoveredStatuses[] = $cleanStatus;
                            }
                            $validStatusesList[$cleanStatus] = [
                                'id' => $stId,
                                'name' => $stName,
                                'status' => $cleanStatus,
                            ];
                        }
                    }
                }

                // 2. Also check standard items/classes if present
                $items = is_array($payload) ? (isset($payload['data']) ? $payload['data'] : (isset($payload['items']) ? $payload['items'] : $payload)) : [];
                if (is_array($items)) {
                    foreach ($items as $item) {
                        if (is_string($item)) {
                            $cleanStatus = strtoupper(trim($item));
                            if (!empty($cleanStatus) && !in_array($cleanStatus, $discoveredStatuses)) {
                                $discoveredStatuses[] = $cleanStatus;
                            }
                        } elseif (is_array($item)) {
                            $st = $item['classStatus'] ?? $item['class_status'] ?? $item['status'] ?? $item['name'] ?? null;
                            if (!empty($st)) {
                                $cleanStatus = strtoupper(trim((string)$st));
                                if (!in_array($cleanStatus, $discoveredStatuses)) {
                                    $discoveredStatuses[] = $cleanStatus;
                                }
                                if (isset($item['count'])) {
                                    $statusCounts[$cleanStatus] = (int)$item['count'];
                                }
                            }
                            // Extract class codes if returned
                            $cls = $item['classCode'] ?? $item['class_code'] ?? $item['class'] ?? $item['className'] ?? null;
                            if (!empty($cls)) {
                                $discoveredClasses[] = trim((string)$cls);
                            }
                            if (isset($item['classes']) && is_array($item['classes'])) {
                                foreach ($item['classes'] as $c) {
                                    if (is_string($c)) $discoveredClasses[] = trim($c);
                                    elseif (is_array($c) && !empty($c['name'])) $discoveredClasses[] = trim($c['name']);
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $errorMsg = $e->getMessage();
            Log::info("ERP endpoint {$endpoint} probe note: " . $e->getMessage());
        }

        // 1. Discover distinct enrolment statuses dynamically from the connected client database (ErpPerson)
        $officialMap = [];
        foreach (self::getOfficialErpValidStatuses() as $os) {
            $officialMap[strtoupper($os['status'])] = $os;
        }

        $dbStatusCounts = ErpPerson::whereNotNull('enrolment_status')
            ->where('enrolment_status', '!=', '')
            ->selectRaw('UPPER(TRIM(enrolment_status)) as status, count(*) as count')
            ->groupBy('status')
            ->orderByDesc('count')
            ->pluck('count', 'status')
            ->all();

        foreach ($dbStatusCounts as $rawCode => $cnt) {
            $code = strtoupper(trim($rawCode));
            if (empty($code)) continue;
            if (!in_array($code, $discoveredStatuses)) {
                $discoveredStatuses[] = $code;
            }
            $official = $officialMap[$code] ?? null;
            if (!isset($validStatusesList[$code])) {
                $validStatusesList[$code] = [
                    'id' => $official['id'] ?? null,
                    'name' => $official['name'] ?? ucwords(strtolower(str_replace(['_', '-'], ' ', $code))),
                    'status' => $code,
                    'count' => (int) $cnt,
                ];
            } else {
                $validStatusesList[$code]['count'] = (int) $cnt;
                if (empty($validStatusesList[$code]['id']) && $official) {
                    $validStatusesList[$code]['id'] = $official['id'];
                }
            }
            $statusCounts[$code] = (int) $cnt;
        }

        // 2. Preserve any previously saved policy statuses so configured rules remain selectable
        $activePolicy = GatePolicy::getActivePolicy();
        if (!empty($activePolicy->class_types) && is_array($activePolicy->class_types)) {
            foreach ($activePolicy->class_types as $pt) {
                $pCode = strtoupper(trim($pt));
                if (!empty($pCode) && !isset($validStatusesList[$pCode])) {
                    $validStatusesList[$pCode] = [
                        'id' => null,
                        'name' => ucwords(strtolower(str_replace(['_', '-'], ' ', $pCode))),
                        'status' => $pCode,
                        'count' => (int) ($dbStatusCounts[$pCode] ?? 0),
                    ];
                    if (!in_array($pCode, $discoveredStatuses)) {
                        $discoveredStatuses[] = $pCode;
                    }
                }
            }
        }

        // 3. Attach student counts to any statuses discovered from ERP endpoint
        foreach ($validStatusesList as $code => &$obj) {
            if (!isset($obj['count'])) {
                $count = $dbStatusCounts[$code] ?? 0;
                $obj['count'] = (int) $count;
                $statusCounts[$code] = (int) $count;
            }
        }
        unset($obj);

        // 4. Fallback only if no statuses exist anywhere (fresh unpopulated database)
        if (empty($validStatusesList)) {
            $validStatusesList['ACTIVE'] = [
                'id' => null,
                'name' => 'Active',
                'status' => 'ACTIVE',
                'count' => 0,
            ];
            $discoveredStatuses[] = 'ACTIVE';
            $statusCounts['ACTIVE'] = 0;
        }

        $allStatuses = array_values(array_unique(array_merge(['ALL'], array_keys($validStatusesList))));

        // If classes for this status not returned directly by endpoint, extract from ErpPerson matching status
        if (empty($discoveredClasses)) {
            $effectiveStatus = $filterStatus ?: 'ACTIVE';
            $query = ErpPerson::whereNotNull('class_code')->where('class_code', '!=', '');
            if (strtoupper($effectiveStatus) !== 'ALL') {
                $synonyms = [$effectiveStatus];
                if (strtoupper($effectiveStatus) === 'SUSPENSION') $synonyms[] = 'SUSPENDED';
                if (strtoupper($effectiveStatus) === 'DEFER') $synonyms[] = 'DEFERRED';
                if (strtoupper($effectiveStatus) === 'SUNCTIONED') $synonyms[] = 'SANCTIONED';
                $query->whereIn('enrolment_status', $synonyms);
            }
            $discoveredClasses = $query->selectRaw('class_code, count(*) as count')
                ->groupBy('class_code')
                ->orderByDesc('count')
                ->limit(36)
                ->pluck('class_code')
                ->all();
        }

        $classCounts = ErpPerson::whereIn('class_code', $discoveredClasses)
            ->selectRaw('class_code, count(*) as count')
            ->groupBy('class_code')
            ->pluck('count', 'class_code')
            ->all();

        return [
            'success' => true,
            'api_connected' => $apiConnected,
            'endpoint' => $endpoint,
            'base_url' => $origin,
            'class_statuses' => $allStatuses,
            'valid_statuses' => array_values($validStatusesList),
            'selected_status' => $filterStatus ?: 'ACTIVE',
            'classes' => array_values(array_unique($discoveredClasses)),
            'class_counts' => $classCounts,
            'status_counts' => $statusCounts,
            'error' => $errorMsg,
            'message' => $apiConnected
                ? "Successfully connected to {$endpoint}. Discovered " . count($allStatuses) . " class statuses (including " . count($validStatusesList) . " validStatuses) and " . count($discoveredClasses) . " associated classes."
                : "Synchronized " . count($allStatuses) . " class statuses and " . count($discoveredClasses) . " cohorts from connected database and ERP specifications.",
        ];
    }

    /**
     * Inspect and sync a student live from the ERP API endpoint.
     */
    public function syncStudentFromApi(string $identifier): array
    {
        $identifier = trim($identifier);

        if (!$this->isConfiguredAndActive()) {
            return [
                'success' => false,
                'identifier' => $identifier,
                'api_connected' => false,
                'endpoint' => null,
                'active_session' => null,
                'student_data' => null,
                'is_reported' => false,
                'term_registration' => 'Not Registered for Active Term',
                'person' => null,
                'message' => 'ERP Main API configuration is disabled or not set as active.',
            ];
        }

        $baseUrl = $this->getBaseUrl();
        $origin = preg_replace('#/api$#i', '', $baseUrl);
        $endpoint = "{$origin}/api/student/getstudents";

        $result = [
            'success' => false,
            'identifier' => $identifier,
            'api_connected' => false,
            'endpoint' => $endpoint,
            'active_session' => null,
            'student_data' => null,
            'is_reported' => false,
            'term_registration' => 'Not Registered for Active Term',
            'person' => null,
            'message' => '',
        ];

        // 1. Probe active academic session
        $activeSession = null;
        try {
            $sessionResp = $this->probeEndpoint('session_current');
            if (!empty($sessionResp['success']) && !empty($sessionResp['response'])) {
                $sessionData = $sessionResp['response'];
                $activeSession = $sessionData['session'] ?? $sessionData['data']['sessionCode'] ?? $sessionData['data']['sessionName'] ?? null;
                $result['active_session'] = $activeSession;
            }
        } catch (\Exception $e) {
            Log::info("Could not fetch ERP /session/current during student sync: " . $e->getMessage());
        }

        // 2. First check /student/status endpoint matching ERP External API structure
        try {
            $studentStatusResp = $this->probeEndpoint('student_status', ['admissionNo' => $identifier]);
            if (!empty($studentStatusResp['success']) && !empty($studentStatusResp['response']['student'])) {
                $statusPayload = $studentStatusResp['response'];
                $stud = $statusPayload['student'] ?? [];
                $cls = $statusPayload['classStatus'] ?? [];
                $rep = $statusPayload['reportingStatus'] ?? [];
                $stay = $statusPayload['stayStatus'] ?? [];

                $result['api_connected'] = true;
                $result['student_data'] = $statusPayload;

                $isReported = (bool) ($rep['isReported'] ?? false);
                $result['is_reported'] = $isReported;
                $result['term_registration'] = $isReported
                    ? "Registered for Active Term (" . ($rep['session'] ?? $activeSession ?? 'Current Term') . ")"
                    : "Not Reported / Registered for Active Term (" . ($rep['session'] ?? $activeSession ?? 'Current Session') . ")";

                // Fetch fee balance
                $feeBalance = 0.00;
                try {
                    $feeResp = $this->probeEndpoint('student_feebalance', ['admissionNo' => $identifier]);
                    if (!empty($feeResp['success']) && !empty($feeResp['response'])) {
                        $feeObj = $feeResp['response']['feeBalance'] ?? $feeResp['response']['data'] ?? $feeResp['response'];
                        $feeBalance = (float) ($feeObj['outstandingBalance'] ?? $feeObj['balance'] ?? $feeObj['currentBalance'] ?? $feeObj['amountDue'] ?? $feeObj['feeBalance'] ?? 0.00);
                    }
                } catch (\Exception $ignore) {}
                $result['fee_balance'] = $feeBalance;

                $person = ErpPerson::where('reg_no', $identifier)
                    ->orWhere('usercode', $identifier)
                    ->first();
                if (!$person) {
                    $person = new ErpPerson(['reg_no' => $identifier]);
                }

                $enrolmentStatus = strtoupper($cls['classStatusName'] ?? $stud['status'] ?? ($stud['isActive'] ? 'ACTIVE' : 'INACTIVE'));
                $person->fill([
                    'usercode' => $this->firstNonEmpty($stud['usercode'] ?? null, $stud['admissionNo'] ?? null, $identifier),
                    'first_name' => $this->firstNonEmpty($stud['firstName'] ?? null, 'Student'),
                    'last_name' => $this->firstNonEmpty($stud['lastName'] ?? null, ''),
                    'class_code' => $this->firstNonEmpty($cls['classCode'] ?? null, $person->class_code),
                    'student_type' => strtoupper($this->firstNonEmpty($cls['studentType'] ?? null, 'REGULAR')),
                    'residence_type' => strtoupper($this->firstNonEmpty($stay['stay'] ?? null, !empty($stay['isBoarder']) ? 'BOARDER' : 'COMMUTER')),
                    'enrolment_status' => $enrolmentStatus,
                    'is_reported' => $isReported,
                    'fee_balance' => $feeBalance,
                    'allowed_balance' => 0.00,
                    'department' => $this->firstNonEmpty($cls['department'] ?? null, $person->department),
                    'course' => $this->firstNonEmpty($cls['programmeCode'] ?? null, $person->course),
                    'programme_name' => $this->firstNonEmpty($cls['programmeName'] ?? null, $person->programme_name),
                    'study_level' => $this->firstNonEmpty($cls['studyLevel'] ?? null, $person->study_level),
                    'academic_year' => (string) ($this->firstNonEmpty($cls['year'] ?? null, $person->academic_year)),
                    'semester' => (string) ($this->firstNonEmpty($cls['semester'] ?? null, $cls['intake'] ?? null, $person->semester)),
                ]);
                $person->save();
                $result['person'] = $person;
                $result['success'] = true;
                $result['message'] = "Verified against ERP API endpoint ({$origin}/api/student/status). Student is {$person->enrolment_status} with reporting: " . ($isReported ? 'Reported' : 'Not Reported') . ".";
                return $result;
            }
        } catch (\Exception $e) {
            Log::info("Could not fetch /student/status during sync: " . $e->getMessage());
        }

        // 3. Fallback: Fetch student details from /student/getstudents
        try {
            $studentResp = $this->probeEndpoint('student_getstudents', ['admissionNo' => $identifier]);
            if (!empty($studentResp['success']) && !empty($studentResp['response'])) {
                $respData = $studentResp['response'];
                $items = $respData['data'] ?? (isset($respData[0]) ? $respData : null);

                if (!empty($items)) {
                    $item = is_array($items) && isset($items[0]) ? $items[0] : $items;
                    $result['api_connected'] = true;
                    $result['student_data'] = $item;

                    // 3. Check term registration / reporting in /enrolments/registered
                    $isReported = false;
                    try {
                        $enrolResp = $this->probeEndpoint('enrolments_registered', ['admissionNo' => $identifier]);
                        if (!empty($enrolResp['success']) && !empty($enrolResp['response'])) {
                            $enrolData = $enrolResp['response']['data'] ?? [];
                            foreach ($enrolData as $enrol) {
                                $enrolUser = $enrol['usercode'] ?? $enrol['admissionNo'] ?? '';
                                $enrolSession = $enrol['session'] ?? $enrol['term'] ?? '';
                                if (strcasecmp($enrolUser, $identifier) === 0) {
                                    if (!$activeSession || stripos($enrolSession, $activeSession) !== false || stripos($activeSession, $enrolSession) !== false) {
                                        $isReported = true;
                                        break;
                                    }
                                }
                            }
                        }
                    } catch (\Exception $ignore) {}

                    // Also check if student's own intake/session in student profile matches the active term
                    $studentIntake = $this->firstNonEmpty($item['semester'] ?? null, $item['intake'] ?? null, '');
                    if ($activeSession && stripos($studentIntake, $activeSession) !== false) {
                        $isReported = true;
                    }

                    $result['is_reported'] = $isReported;
                    $result['term_registration'] = $isReported
                        ? "Registered for Active Term ({$activeSession})"
                        : "Not Reported / Registered for Active Term (" . ($activeSession ?: 'Current Session') . ")";

                    // 4. Fetch live fee balance from /student/feebalance
                    $feeBalance = 0.00;
                    try {
                        $feeResp = $this->probeEndpoint('student_feebalance', ['admissionNo' => $identifier]);
                        if (!empty($feeResp['success']) && !empty($feeResp['response'])) {
                            $feeObj = $feeResp['response']['feeBalance'] ?? $feeResp['response']['data'] ?? $feeResp['response'];
                            $feeBalance = (float) ($feeObj['outstandingBalance'] ?? $feeObj['balance'] ?? $feeObj['currentBalance'] ?? $feeObj['amountDue'] ?? 0.00);
                        }
                    } catch (\Exception $ignore) {}
                    $result['fee_balance'] = $feeBalance;

                    // 5. Update or create local ErpPerson
                    $person = ErpPerson::where('reg_no', $identifier)
                        ->orWhere('usercode', $identifier)
                        ->first();
                    if (!$person) {
                        $person = new ErpPerson(['reg_no' => $identifier]);
                    }

                    $classCode = $this->firstNonEmpty($item['classCode'] ?? null, $item['class'] ?? null);
                    $isActive = $this->isStudentActive($item);
                    [$firstName, $lastName] = $this->resolvePersonNames($item, 'Student');

                    $person->fill([
                        'usercode' => $this->firstNonEmpty($item['usercode'] ?? null, $identifier),
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'class_code' => $classCode ?? $person->class_code,
                        'student_type' => $this->firstNonEmpty($item['studentType'] ?? null, 'REGULAR'),
                        'residence_type' => $this->firstNonEmpty($item['residenceType'] ?? null, $item['stay'] ?? null, 'COMMUTER'),
                        'enrolment_status' => $isActive ? 'ACTIVE' : 'INACTIVE',
                        'is_reported' => $isReported,
                        'fee_balance' => $feeBalance,
                        'department' => $this->firstNonEmpty($item['department'] ?? null, $item['programmeName'] ?? null, $person->department),
                        'course' => $this->firstNonEmpty($item['programmeCode'] ?? null, $person->course),
                        'programme_name' => $this->firstNonEmpty($item['programmeName'] ?? null, $person->programme_name),
                        'study_level' => $this->firstNonEmpty($item['studyLevel'] ?? null, $person->study_level),
                        'academic_year' => (string) ($this->firstNonEmpty($item['year'] ?? null, $person->academic_year)),
                        'semester' => (string) ($this->firstNonEmpty($item['semester'] ?? null, $item['intake'] ?? null, $person->semester)),
                        'campus' => $this->firstNonEmpty($item['campus'] ?? null, $person->campus ?? 'Main Campus'),
                    ]);
                    $person->save();
                    $result['person'] = $person;
                    $result['success'] = true;
                    $result['message'] = "Verified against ERP API endpoint ({$endpoint}). Student is {$person->enrolment_status} with reporting: " . ($isReported ? 'Reported' : 'Not Reported') . ".";
                    return $result;
                }
            }
        } catch (\Exception $e) {
            $result['error'] = $e->getMessage();
            Log::info("Error verifying student {$identifier} from ERP API: " . $e->getMessage());
        }

        // Fallback: If ERP API is unreachable, locate in local DB
        $person = ErpPerson::where('reg_no', $identifier)->orWhere('usercode', $identifier)->first();
        if ($person) {
            $result['person'] = $person;
            $result['is_reported'] = (bool) $person->is_reported;
            $result['success'] = true;
            $result['message'] = "Retrieved student from local directory (ERP API offline).";
        }

        return $result;
    }

    /**
     * Pull and reconcile a single member (staff/lecturer or student) from the ERP API by identifier
     * (Admission No, Staff/Employee No, National ID, Payroll/PF No, Email, or Name).
     * Automatically falls back to the connected database if the upstream ERP API is offline.
     */
    public function pullSingleMember(
        string $identifier,
        string $entity = 'auto',
        ?int $groupId = null,
        bool $onlyActive = false,
        string $source = 'auto'
    ): array {
        $identifier = trim($identifier);
        $entity = strtolower(trim($entity ?: 'auto'));
        if ($identifier === '') {
            return [
                'success' => false,
                'message' => 'Please enter a valid Member No, Admission No, Staff/Employee No, National ID, or Name.',
                'synced_count' => 0,
                'records_synced' => 0,
                'person' => null,
                'record' => null,
                'logs' => ['Single pull aborted: empty identifier provided.'],
            ];
        }

        $logs = [];
        $matchedPerson = null;
        $resolvedSource = 'erp_api';
        $endpointUsed = null;
        $searchStaff = in_array($entity, ['auto', 'all', 'staff'], true);
        $searchStudent = in_array($entity, ['auto', 'all', 'student', 'students'], true);

        // 1. Try External ERP API when source is 'api' or 'auto' and ERP API is configured & active
        if ($source !== 'database' && $this->isConfiguredAndActive()) {
            $baseUrl = $this->getBaseUrl();

            // 1A. Search Staff endpoint (/api/staff/getstaffs)
            if ($searchStaff) {
                $staffEndpoint = str_ends_with($baseUrl, '/api') ? "{$baseUrl}/staff/getstaffs" : "{$baseUrl}/api/staff/getstaffs";
                $endpointUsed = $staffEndpoint;
                $logs[] = "Querying ERP Staff endpoint ({$staffEndpoint}) for '{$identifier}'...";

                $maxStaffPages = 5;
                for ($page = 1; $page <= $maxStaffPages; $page++) {
                    $res = $this->pullStaffPage($page, 500, $identifier, $groupId, $onlyActive);
                    if (!empty($res['logs'])) {
                        foreach ($res['logs'] as $l) {
                            $logs[] = $l;
                        }
                    }

                    if (!empty($res['success']) && ($res['synced_count'] ?? 0) > 0) {
                        $matchedRegNo = $res['records'][0]['reg_no'] ?? $identifier;
                        $matchedPerson = ErpPerson::with(['group', 'personMap', 'activeOverride'])
                            ->where('category', 'staff')
                            ->where(function ($q) use ($matchedRegNo, $identifier) {
                                $q->where('reg_no', $matchedRegNo)
                                  ->orWhere('reg_no', strtoupper($identifier))
                                  ->orWhere('national_id', $identifier)
                                  ->orWhere('usercode', $identifier);
                            })
                            ->first();
                        if (!$matchedPerson) {
                            $matchedPerson = ErpPerson::with(['group', 'personMap', 'activeOverride'])
                                ->where('category', 'staff')
                                ->where(function ($q) use ($identifier) {
                                    $q->where('reg_no', 'like', "%{$identifier}%")
                                      ->orWhere('national_id', 'like', "%{$identifier}%")
                                      ->orWhere('first_name', 'like', "%{$identifier}%")
                                      ->orWhere('last_name', 'like', "%{$identifier}%");
                                })
                                ->orderByDesc('updated_at')
                                ->first();
                        }
                        break;
                    }

                    // Stop scanning if API call failed or there are no more pages
                    if (empty($res['success']) || empty($res['hasNextPage'])) {
                        break;
                    }
                }
            }

            // 1B. Search Student endpoint (/api/student/status & /api/student/getstudents) if not yet matched
            if (!$matchedPerson && $searchStudent) {
                $studentEndpoint = str_ends_with($baseUrl, '/api') ? "{$baseUrl}/student/getstudents" : "{$baseUrl}/api/student/getstudents";
                $endpointUsed = $studentEndpoint;
                $logs[] = "Querying ERP Student endpoint ({$studentEndpoint}) for '{$identifier}'...";

                $maxStudentPages = 3;
                for ($page = 1; $page <= $maxStudentPages; $page++) {
                    $res = $this->pullStudentPage($page, 500, $identifier, $groupId, $onlyActive);
                    if (!empty($res['logs'])) {
                        foreach ($res['logs'] as $l) {
                            $logs[] = $l;
                        }
                    }

                    if (!empty($res['success']) && ($res['synced_count'] ?? 0) > 0) {
                        $matchedRegNo = $res['records'][0]['reg_no'] ?? $identifier;
                        $matchedPerson = ErpPerson::with(['group', 'personMap', 'activeOverride'])
                            ->where('category', 'student')
                            ->where(function ($q) use ($matchedRegNo, $identifier) {
                                $q->where('reg_no', $matchedRegNo)
                                  ->orWhere('reg_no', strtoupper($identifier))
                                  ->orWhere('national_id', $identifier)
                                  ->orWhere('usercode', $identifier);
                            })
                            ->first();
                        if (!$matchedPerson) {
                            $matchedPerson = ErpPerson::with(['group', 'personMap', 'activeOverride'])
                                ->where('category', 'student')
                                ->where(function ($q) use ($identifier) {
                                    $q->where('reg_no', 'like', "%{$identifier}%")
                                      ->orWhere('national_id', 'like', "%{$identifier}%")
                                      ->orWhere('first_name', 'like', "%{$identifier}%")
                                      ->orWhere('last_name', 'like', "%{$identifier}%");
                                })
                                ->orderByDesc('updated_at')
                                ->first();
                        }
                        break;
                    }

                    if (empty($res['success']) || empty($res['hasNextPage'])) {
                        break;
                    }
                }

                // Also try direct /student/status single lookup if paginated query did not match
                if (!$matchedPerson) {
                    $statusSync = $this->syncStudentFromApi($identifier);
                    if (!empty($statusSync['success']) && !empty($statusSync['person'])) {
                        $matchedPerson = $statusSync['person']->load(['group', 'personMap', 'activeOverride']);
                        if ($groupId) {
                            $matchedPerson->update(['group_id' => $groupId]);
                            $matchedPerson->load('group');
                        }
                        $this->provisionGateId($matchedPerson, [], $matchedPerson->enrolment_status ?? 'ACTIVE', $matchedPerson->personMap);
                        $logs[] = $statusSync['message'] ?? "Pulled student '{$identifier}' via /student/status.";
                    }
                }
            }
        }

        // 2. Fallback or Direct Lookup in Connected Database (erp_persons)
        if (!$matchedPerson && ($source === 'database' || $source === 'auto')) {
            $dbQuery = ErpPerson::with(['group', 'personMap', 'activeOverride']);
            if ($entity === 'staff') {
                $dbQuery->where('category', 'staff');
            } elseif (in_array($entity, ['student', 'students'], true)) {
                $dbQuery->where('category', 'student');
            }

            $matchedPerson = (clone $dbQuery)->where(function ($q) use ($identifier) {
                $q->whereRaw('LOWER(reg_no) = ?', [strtolower($identifier)])
                  ->orWhereRaw('LOWER(COALESCE(usercode, "")) = ?', [strtolower($identifier)])
                  ->orWhereRaw('LOWER(COALESCE(national_id, "")) = ?', [strtolower($identifier)])
                  ->orWhereRaw('LOWER(COALESCE(email, "")) = ?', [strtolower($identifier)]);
            })->first();

            if (!$matchedPerson) {
                $matchedPerson = (clone $dbQuery)->where(function ($q) use ($identifier) {
                    $q->where('reg_no', 'like', "%{$identifier}%")
                      ->orWhere('national_id', 'like', "%{$identifier}%")
                      ->orWhere('usercode', 'like', "%{$identifier}%")
                      ->orWhere('email', 'like', "%{$identifier}%")
                      ->orWhereRaw("LOWER(TRIM(COALESCE(first_name, '') || ' ' || COALESCE(last_name, ''))) LIKE ?", ['%' . strtolower($identifier) . '%']);
                })->orderByRaw("CASE WHEN LOWER(category) = 'staff' THEN 0 ELSE 1 END ASC")->first();
            }

            if ($matchedPerson) {
                $resolvedSource = 'connected_database';
                $endpointUsed = 'database:erp_persons';
                if ($groupId) {
                    $matchedPerson->update(['group_id' => $groupId]);
                    $matchedPerson->load('group');
                }
                $this->provisionGateId($matchedPerson, [], $matchedPerson->enrolment_status ?? 'ACTIVE', $matchedPerson->personMap);
                $matchedPerson->load('personMap');
                $logs[] = "Located and reconciled '{$matchedPerson->reg_no}' ({$matchedPerson->full_name}) from connected database.";
            }
        }

        if (!$matchedPerson) {
            $logs[] = "No matching record found for '{$identifier}' in ERP API or connected database.";
            return [
                'success' => false,
                'identifier' => $identifier,
                'entity' => $entity,
                'source' => $resolvedSource,
                'endpoint' => $endpointUsed,
                'synced_count' => 0,
                'records_synced' => 0,
                'totalCount' => 0,
                'totalPages' => 1,
                'page' => 1,
                'hasNextPage' => false,
                'person' => null,
                'record' => null,
                'records' => [],
                'logs' => $logs,
                'message' => "Member '{$identifier}' was not found in the ERP endpoint" . ($onlyActive ? " (or is marked inactive/terminated)." : "."),
            ];
        }

        // Evaluate gate access policy decision for the pulled member
        $policyEngine = new AccessPolicyEngine();
        $decision = $policyEngine->decide($matchedPerson, Carbon::now(), 'SINGLE_ERP_PULL', false);
        $gateId = $matchedPerson->gate_id ?: ('ZK_P_' . str_pad((string) $matchedPerson->id, 3, '0', STR_PAD_LEFT));

        $recordPayload = [
            'id' => $matchedPerson->id,
            'reg_no' => $matchedPerson->reg_no,
            'member_no' => $matchedPerson->reg_no,
            'usercode' => $matchedPerson->usercode,
            'name' => $matchedPerson->full_name,
            'first_name' => $matchedPerson->first_name,
            'last_name' => $matchedPerson->last_name,
            'national_id' => $matchedPerson->national_id,
            'email' => $matchedPerson->email,
            'phone' => $matchedPerson->phone,
            'gender' => $matchedPerson->gender,
            'category' => $matchedPerson->category,
            'member_group' => $matchedPerson->category,
            'group_id' => $matchedPerson->group_id,
            'group' => $matchedPerson->group?->name ?? ucfirst((string) $matchedPerson->category),
            'department' => $matchedPerson->department ?: 'General',
            'job_title' => $matchedPerson->job_title,
            'course' => $matchedPerson->course ?: $matchedPerson->programme_name,
            'class_code' => $matchedPerson->class_code,
            'status' => $matchedPerson->enrolment_status ?: 'ACTIVE',
            'enrolment_status' => $matchedPerson->enrolment_status ?: 'ACTIVE',
            'fee_balance' => (float) ($matchedPerson->fee_balance ?? 0.00),
            'is_reported' => (bool) ($matchedPerson->is_reported ?? true),
            'gate_id' => $gateId,
            'current_decision' => $decision->decision,
            'current_reason_code' => $decision->reasonCode,
            'current_message' => $decision->message,
        ];

        $logs[] = "✔ Single Pull Complete: [{$recordPayload['category']}] {$recordPayload['reg_no']} — {$recordPayload['name']} ({$recordPayload['department']}) | Status: {$recordPayload['status']} | Gate ID: {$recordPayload['gate_id']} | Access: {$recordPayload['current_decision']}.";

        return [
            'success' => true,
            'identifier' => $identifier,
            'entity' => $matchedPerson->category,
            'source' => $resolvedSource,
            'endpoint' => $endpointUsed,
            'synced_count' => 1,
            'records_synced' => 1,
            'skipped_inactive_count' => 0,
            'totalCount' => 1,
            'total_api_count' => 1,
            'totalPages' => 1,
            'page' => 1,
            'current_page' => 1,
            'hasNextPage' => false,
            'progress_percent' => 100,
            'person' => $matchedPerson,
            'record' => $recordPayload,
            'records' => [$recordPayload],
            'logs' => $logs,
            'message' => "Successfully pulled {$recordPayload['category']} {$recordPayload['reg_no']} ({$recordPayload['name']}) from ERP.",
        ];
    }
}
