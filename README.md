# Smart Room Monitor

Laravel web dashboard and REST API for a Smart Room Environment & Occupancy Monitor using ESP32, DHT11, and PIR sensors.

## Overview

An ESP32 reads temperature and humidity from a DHT11 sensor and detects motion with a PIR sensor, then sends the readings to this Laravel application through its REST API. The readings are stored as sensor logs and shown on a web dashboard, together with the room, condition, and LED status.

## Features

- Web dashboard for monitoring the room environment and occupancy
- REST API endpoint for receiving sensor data from the ESP32
- API key check on incoming sensor data
- Sensor log storage for temperature, humidity, motion, room status, condition status, and LED status

## Tech Stack

- Laravel (PHP)
- Blade templates
- ESP32 microcontroller
- DHT11 temperature and humidity sensor
- PIR motion sensor

## Getting Started

### Prerequisites

- PHP 8.3 or newer
- Composer
- Node.js and npm
- A database supported by Laravel

### Installation

```bash
git clone https://github.com/NathanaelSianipar/smart-room.git
cd smart-room
composer install
cp .env.example .env
php artisan key:generate
```

Configure your database connection in `.env`, then add the API key that the ESP32 must send with its requests:

```env
IOT_API_KEY=your-secret-key
```

The value of `IOT_API_KEY` must match the `api_key` header sent by the ESP32. Keep the real key only in your local `.env` file and on the device; never commit it to the repository.

Then run the migrations and start the application:

```bash
php artisan migrate
npm install
npm run build
php artisan serve
```

Open the dashboard in your browser at the local address shown by `php artisan serve`.

## API

### Send sensor data

`POST /api/sensor-data`

Send the API key in the `api_key` header and the sensor readings as JSON, for example:

```json
{
  "temperature": 28.5,
  "humidity": 65,
  "motion_detected": true
}
```

### Get dashboard data

`GET /api/dashboard-data`

Returns the latest sensor data used by the dashboard.

### Sensor fields

| Field | Description |
| --- | --- |
| `temperature` | Room temperature from the DHT11 sensor |
| `humidity` | Room humidity from the DHT11 sensor |
| `motion_detected` | Whether the PIR sensor detected motion |
| `room_status` | Current room status |
| `condition_status` | Current environment condition status |
| `led_status` | Current LED status |

## License

This project is open-sourced software licensed under the MIT license.
