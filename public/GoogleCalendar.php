<?php
class GoogleCalendar {
    private $accessToken;

    public function __construct($accessToken) {
        $this->accessToken = $accessToken;
    }

    public function createEvent($taskData) {
    $startDateTime = $taskData['task_date'] . 'T' . $taskData['task_time'] . ':00';
    $endDateTime = date('Y-m-d\TH:i:s', strtotime($startDateTime . ' +1 hour'));

    $event = [
        'summary'     => $taskData['subject'],
        'description' => $taskData['description'],
        'start' => [
            'dateTime' => $startDateTime,
            'timeZone' => 'Asia/Kolkata',
        ],
        'end' => [
            'dateTime' => $endDateTime,
            'timeZone' => 'Asia/Kolkata',
        ],
    ];

if (!empty($taskData['attendees'])) {
    $valid_emails = array_filter($taskData['attendees'], function($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    });
    if (!empty($valid_emails)) {
        $event['attendees'] = array_map(function($email) {
            return ['email' => $email];
        }, $valid_emails);
    }
}

    $ch = curl_init('https://www.googleapis.com/calendar/v3/calendars/primary/events');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $this->accessToken,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $eventData = json_decode($response, true);
        return $eventData['id'];
    }

    error_log("Google Calendar API error: $response");

    return false;
}

public function updateEvent($eventId, $taskData) {
	$startDateTime = $taskData['task_date'] . 'T' . $taskData['task_time'] . ':00';
	$endDateTime = date('Y-m-d\TH:i:s', strtotime($startDateTime . ' +1 hour'));

	$event = [
		'summary'     => $taskData['subject'],
		'description' => $taskData['description'],
		'start' => [
			'dateTime' => $startDateTime,
			'timeZone' => 'Asia/Kolkata',
		],
		'end' => [
			'dateTime' => $endDateTime,
			'timeZone' => 'Asia/Kolkata',
		],
	];

	if (!empty($taskData['attendees'])) {
		$valid_emails = array_filter($taskData['attendees'], function($email) {
			return filter_var($email, FILTER_VALIDATE_EMAIL);
		});
		if (!empty($valid_emails)) {
			$event['attendees'] = array_map(function($email) {
				return ['email' => $email];
			}, $valid_emails);
		}
	}

	$ch = curl_init('https://www.googleapis.com/calendar/v3/calendars/primary/events/' . $eventId);
	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event));
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Authorization: Bearer ' . $this->accessToken,
		'Content-Type: application/json'
	]);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($httpCode >= 200 && $httpCode < 300) {
		return true;
	}

	error_log("Google Calendar API update error: $response");
	return false;
}

public function deleteEvent($eventId) {
	$url = "https://www.googleapis.com/calendar/v3/calendars/primary/events/$eventId";

	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Authorization: Bearer ' . $this->accessToken,
		'Content-Type: application/json'
	]);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($httpCode == 204) {
		return true; // Deleted
	}

	error_log("Google Calendar API delete error [$httpCode]: $response");
	return false;
}

}
?>