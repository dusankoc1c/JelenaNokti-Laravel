<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CalendarService;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(private CalendarService $calendarService) {}

    public function index(Request $request)
    {
        $weekInput = $request->query('week');

        if (!is_string($weekInput)) {
            $weekInput = null;
        }

        // Link iz mejla (?reservation=ID) otvara nedelju te rezervacije i njene detalje
        $openReservation = $this->calendarService->findActiveReservation($request->query('reservation'));
        $openReservationId = '';

        if ($openReservation !== null) {
            $weekInput = $openReservation->date;
            $openReservationId = (string) $openReservation->id;
        }

        $weekStart = $this->calendarService->getWeekStart($weekInput);

        return view('admin.calendar.index', [
            'slotTimes' => $this->calendarService->getSlotTimes(),
            'days' => $this->calendarService->getWeek($weekStart),
            'weekLabel' => $this->calendarService->getWeekLabel($weekStart),
            'weekStartDate' => $weekStart->toDateString(),
            'previousWeek' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeek' => $weekStart->copy()->addWeek()->toDateString(),
            'openReservationId' => $openReservationId,
        ]);
    }

    public function updateSlots(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'from' => ['required', 'date_format:H:i'],
            'to' => ['required', 'date_format:H:i'],
            'blocked' => ['required', 'boolean'],
        ], [
            'date.required' => __('messages.calendar_invalid_date'),
            'date.date_format' => __('messages.calendar_invalid_date'),
            'date.after_or_equal' => __('messages.calendar_past_date'),
            'from.required' => __('messages.calendar_invalid_time'),
            'from.date_format' => __('messages.calendar_invalid_time'),
            'to.required' => __('messages.calendar_invalid_time'),
            'to.date_format' => __('messages.calendar_invalid_time'),
        ]);

        $this->calendarService->setSlotsBlocked(
            $data['date'],
            $data['from'],
            $data['to'],
            (bool) $data['blocked'],
        );

        return response()->json(['status' => 'ok']);
    }

    public function updateDay(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'closed' => ['required', 'boolean'],
        ], [
            'date.required' => __('messages.calendar_invalid_date'),
            'date.date_format' => __('messages.calendar_invalid_date'),
            'date.after_or_equal' => __('messages.calendar_past_date'),
        ]);

        $this->calendarService->setDayClosed($data['date'], (bool) $data['closed']);

        return response()->json(['status' => 'ok']);
    }
}
