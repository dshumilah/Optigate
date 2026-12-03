<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PullErpMembersCommand extends SyncAttendanceApiCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'members:pull-erp 
                            {--entity=all : Entity to pull: all, student, or staff}
                            {--page-size=1000 : Number of records per batch page (default 1,000)}
                            {--limit=1000000 : Maximum total records to ingest}
                            {--all : Pull all pages until exhaustion}
                            {--include-inactive : Include inactive and completed records (default is active members only)}
                            {--clean : Clean table and reset cache pointers before syncing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest ERP member records using Client-Orchestrated Paged Streaming (Zero-Timeout Chunked Upsert)';
}
