# ChatSpace — Real-Time-Style Chat Room

## Requirements
- XAMPP with Apache and MySQL
- A modern browser
- PHP with PDO MySQL enabled (included in standard XAMPP)

## Installation
1. Copy the `chat_room` folder into `C:\xampp\htdocs\`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin`.
4. Choose **Import**, select `database.sql` from this folder, and click **Import** (or open the SQL tab and run its contents).
5. Check `db.php`. The default XAMPP settings are host `localhost`, username `root`, and an empty password. If your MySQL password is different, update `$dbpass`.
6. Open `http://localhost/chat_room/`.

## Test with multiple users
- Open the app in two different browsers, or one normal and one private/incognito window.
- Enter different usernames.
- Join the same room and send messages.
- Open another room to confirm that its conversation is separate.
- Leave the app open in both windows. The online list shows sessions that have contacted the server within the last 25 seconds.

## How polling works
The JavaScript calls `api.php` every 3 seconds. The PHP file reads messages and active users from MySQL and returns JSON. JavaScript updates the message area and online-user list without reloading the page. This is polling-based chat, not WebSocket communication.

## Database tables
- `rooms`: the available chat rooms.
- `messages`: messages, sender names, room IDs and timestamps.
- `presence`: browser sessions, usernames, current room and last activity time.

## Notes and limitations
- This is an educational local-network/local-machine mini project, not a production messaging service.
- The online list uses a 25-second activity window. A user who closes a browser abruptly may remain listed until that window expires.
- Usernames are simple display names, not verified accounts. Anyone can choose a name, so do not use this as a private or secure identity system.
- For deployment on the public internet, add proper account registration and password hashing, stronger rate limiting, HTTPS, moderation, and additional security review.
