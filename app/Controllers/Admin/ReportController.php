<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Services\ReportService;
use RuntimeException;

/** FR-061 s.d. FR-067: laporan dengan filter periode, export PDF & Excel. */
class ReportController extends BaseController
{
    public function index()
    {
        $type    = (string) ($this->request->getGet('type') ?: 'sales');
        $filters = $this->filters();
        $service = new ReportService();

        try {
            $report = $service->build($type, $filters, $this->accessibleEventIds());
        } catch (RuntimeException $e) {
            return redirect()->to(site_url('admin/reports'))->with('error', $e->getMessage());
        }

        $events = (new EventModel());
        $this->scopeEvents($events);

        return view('admin/reports/index', [
            'title'   => 'Laporan',
            'types'   => ReportService::TYPES,
            'type'    => $type,
            'report'  => $report,
            'filters' => $filters,
            'events'  => $events->orderBy('event_date', 'DESC')->findAll(),
        ]);
    }

    public function export()
    {
        $type    = (string) $this->request->getGet('type');
        $format  = (string) $this->request->getGet('format');
        $filters = $this->filters();
        $service = new ReportService();

        try {
            $report = $service->build($type, $filters, $this->accessibleEventIds());
            $name   = 'Laporan-' . url_title($report['title'], '-', true) . '-' . date('Ymd-His');
            log_activity('report.export', "Export {$report['title']} ({$format})");

            if ($format === 'excel') {
                return $this->response
                    ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                    ->setHeader('Content-Disposition', "attachment; filename=\"{$name}.xlsx\"")
                    ->setBody($service->toExcel($report, $filters));
            }

            return $this->response->setContentType('application/pdf')
                ->setHeader('Content-Disposition', "attachment; filename=\"{$name}.pdf\"")
                ->setBody($service->toPdf($report, $filters));
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function filters(): array
    {
        $from = (string) $this->request->getGet('from');
        $to   = (string) $this->request->getGet('to');
        $ok   = static fn ($d) => $d !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        return [
            'from'     => $ok($from) ? $from : '',
            'to'       => $ok($to) ? $to : '',
            'event_id' => (int) $this->request->getGet('event_id') ?: '',
        ];
    }
}
