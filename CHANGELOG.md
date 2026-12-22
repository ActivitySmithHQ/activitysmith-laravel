## 1.2.0

Adds team member targeting. Route a notifiable to `Recipients::users(...)`, or set `users` on a `PushNotificationMessage`, to send a Push Notification only to those team members. Live Activities still go to the whole account or to Channels. Requires `activitysmith/activitysmith` 1.20.0.

## 1.1.0

Adds scheduling. Pass `sendAt` or `sendInSeconds` to `PushNotificationMessage`, `LiveActivityMessage::stream()`, or `LiveActivityMessage::end()` to send it later, up to 30 days ahead.

## 1.0.0

Adds `relevanceScore` to Live Activity stream messages, so the Live Activity with the highest score shows first in the Dynamic Island and on the Lock Screen.

## 0.1.0

The first release of the Laravel package. Send Push Notifications and Live Activities as channels in Laravel notifications, and inject the full ActivitySmith PHP SDK into controllers, commands, and jobs.
