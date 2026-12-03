<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** @var list<string> */
    protected $helpers = ['url', 'form', 'text', 'tiketin'];

    protected $session;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->session = service('session');
    }

    protected function user(): ?array
    {
        return auth_user();
    }

    protected function isAdmin(): bool
    {
        return auth_role() === 'admin';
    }

    /**
     * Otorisasi berbasis kepemilikan data (PRD 10.2 & 18):
     * Admin -> semua event; Organizer -> event miliknya; Officer -> event yang ditugaskan.
     */
    protected function canAccessEvent(int $eventId, ?array $event = null): bool
    {
        $role = auth_role();
        if ($role === 'admin') {
            return true;
        }
        $event ??= (new EventModel())->withDeleted()->find($eventId);
        if (! $event) {
            return false;
        }
        if ($role === 'organizer') {
            return (int) $event['organizer_id'] === auth_id();
        }
        if ($role === 'officer') {
            return in_array($eventId, (new EventOfficerModel())->eventIdsForOfficer(auth_id()), true);
        }

        return false;
    }

    /** Ambil event yang boleh diakses atau lempar 404. */
    protected function findAccessibleEvent(int $id): array
    {
        $event = (new EventModel())->withDetails()->where('events.id', $id)->first();
        if (! $event || ! $this->canAccessEvent($id, $event)) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        return $event;
    }

    /** Daftar ID event yang dapat diakses user aktif; null = semua (admin). */
    protected function accessibleEventIds(): ?array
    {
        return match (auth_role()) {
            'admin'     => null,
            'organizer' => array_map('intval', array_column(
                (new EventModel())->withDeleted()->select('id')->where('organizer_id', auth_id())->findAll(),
                'id'
            )),
            'officer'   => (new EventOfficerModel())->eventIdsForOfficer(auth_id()),
            default     => [],
        };
    }

    /** Terapkan scope event pada query builder/model. */
    protected function scopeEvents($builder, string $column = 'events.id')
    {
        $ids = $this->accessibleEventIds();
        if ($ids !== null) {
            $builder->whereIn($column, $ids === [] ? [0] : $ids);
        }

        return $builder;
    }
}
