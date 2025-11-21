<?php

namespace App\Service;

use App\Entity\PickupRequest;
use App\Entity\StaffActivityAssignment;
use App\Repository\StaffActivityAssignmentRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

class NotificationService
{
    public function __construct(
        private readonly OneSignalService $oneSignalService,
        private readonly TranslatorInterface $translator,
        private readonly StaffActivityAssignmentRepository $staffAssignmentRepo
    ) {
    }

    /**
     * Notify staff members about a pickup request
     *
     * @param PickupRequest $pickupRequest
     * @return int Number of staff members notified
     */
    public function notifyStaffAboutPickup(PickupRequest $pickupRequest): int
    {
        $activity = $pickupRequest->getActivity();
        $child = $pickupRequest->getChild();
        $requestedBy = $pickupRequest->getRequestedBy();

        // Find staff members assigned to this activity with notifications enabled
        $staffAssignments = $this->staffAssignmentRepo->findBy([
            'activity' => $activity,
        ]);

        $notifiedCount = 0;
        $currentTime = new \DateTime();

        foreach ($staffAssignments as $assignment) {
            $staff = $assignment->getStaff();

            // Check if staff member should receive notifications
            if (!$this->canReceiveNotification($assignment, $currentTime)) {
                continue;
            }

            $locale = $staff->getLocale();

            // Prepare notification content in user's locale
            $title = $this->translator->trans(
                'notification.pickup_title',
                [],
                'messages',
                $locale
            );

            $message = $this->translator->trans(
                'notification.parent_arrived',
                [
                    '%parentName%' => $requestedBy->getFullName(),
                    '%childName%' => $child->getFullName(),
                    '%activityName%' => $activity->getName(),
                ],
                'messages',
                $locale
            );

            // Prepare English fallback (required by OneSignal)
            $titleEn = $this->translator->trans(
                'notification.pickup_title',
                [],
                'messages',
                'en'
            );

            $messageEn = $this->translator->trans(
                'notification.parent_arrived',
                [
                    '%parentName%' => $requestedBy->getFullName(),
                    '%childName%' => $child->getFullName(),
                    '%activityName%' => $activity->getName(),
                ],
                'messages',
                'en'
            );

            $data = [
                'type' => 'pickup_request',
                'pickup_request_id' => (string) $pickupRequest->getId(),
            ];

            // Build the URL for the activity view
            // Assuming frontend is at the root and activity view is at /activity/{id}
            $url = sprintf(
                '%s/activities/%s/view',
                'http://localhost:5173',
                $activity->getId()
            );

            // Send OneSignal notification
            try {
                $externalUserId = (string) $staff->getId();

                $this->oneSignalService->sendToUsers(
                    [$externalUserId],
                    $title,
                    $message,
                    $titleEn,
                    $messageEn,
                    $data,
                    $locale,
                    $url
                );
                $notifiedCount++;
            } catch (\Exception $e) {
                // Continue notifying other staff members
            }
        }

        return $notifiedCount;
    }

    /**
     * Check if staff member can receive notifications based on their settings
     */
    private function canReceiveNotification(
        StaffActivityAssignment $assignment,
        \DateTime $currentTime
    ): bool {
        // Check if notifications are enabled
        if (!$assignment->isNotificationsEnabled()) {
            return false;
        }

        // Check time window if set
        $startTime = $assignment->getNotificationStartTime();
        $endTime = $assignment->getNotificationEndTime();

        if ($startTime && $endTime) {
            $currentTimeOnly = \DateTimeImmutable::createFromMutable($currentTime);
            $currentHour = (int) $currentTimeOnly->format('H');
            $currentMinute = (int) $currentTimeOnly->format('i');

            $startHour = (int) $startTime->format('H');
            $startMinute = (int) $startTime->format('i');
            $endHour = (int) $endTime->format('H');
            $endMinute = (int) $endTime->format('i');

            $currentMinutes = $currentHour * 60 + $currentMinute;
            $startMinutes = $startHour * 60 + $startMinute;
            $endMinutes = $endHour * 60 + $endMinute;

            if ($currentMinutes < $startMinutes || $currentMinutes > $endMinutes) {
                return false;
            }
        }

        return true;
    }
}
