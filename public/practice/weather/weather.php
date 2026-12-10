<?php
// CIS 047, Assignment 15: Weather App with Open-Meteo
// Improvements: Fahrenheit/Celsius choice, "feels like" temperature,
// responsive styling, and a way to pick another match for ambiguous names.

function getApiJson(string $url): ?array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false || $status !== 200) {
        return null;
    }

    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

// Build a readable "Name, Region, Country" label from a geocoding result.
function placeLabel(array $place, string $fallback = ''): string
{
    return implode(', ', array_filter([
        $place['name'] ?? $fallback,
        $place['admin1'] ?? '',
        $place['country'] ?? ''
    ]));
}

$error = '';
$locationLabel = '';
$temperature = null;
$feelsLike = null;
$humidity = null;
$windSpeed = null;
$otherMatches = [];

// Units: only accept the two values we offer.
$unit = $_POST['unit'] ?? 'fahrenheit';
if ($unit !== 'celsius') {
    $unit = 'fahrenheit';
}
$tempSymbol = $unit === 'celsius' ? '&deg;C' : '&deg;F';
$windUnit = $unit === 'celsius' ? 'kmh' : 'mph';
$windLabel = $unit === 'celsius' ? 'km/h' : 'mph';

$latitude = null;
$longitude = null;

// STEP 1: Read the HTML form submission.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    $error = 'Please start with the weather lookup form.';
} elseif (isset($_POST['pick_lat'], $_POST['pick_lon'], $_POST['pick_label'])) {
    // The visitor chose one of the alternate matches shown earlier.
    $pickLat = $_POST['pick_lat'];
    $pickLon = $_POST['pick_lon'];
    $pickLabel = $_POST['pick_label'];

    if (!is_numeric($pickLat) || !is_numeric($pickLon) || !is_string($pickLabel) ||
        (float) $pickLat < -90 || (float) $pickLat > 90 ||
        (float) $pickLon < -180 || (float) $pickLon > 180) {
        http_response_code(400);
        $error = 'That location choice was not valid. Please search again.';
    } else {
        $latitude = (float) $pickLat;
        $longitude = (float) $pickLon;
        $locationLabel = substr(trim($pickLabel), 0, 150);
    }
} else {
    $city = $_POST['city'] ?? '';

    if (!is_string($city) || trim($city) === '' || strlen($city) > 100) {
        http_response_code(400);
        $error = 'Please enter a city name (up to 100 bytes).';
    } else {
        $city = trim($city);

        // STEP 2: Convert the city name to coordinates (geocoding).
        // Ask for up to 5 matches so we can offer alternatives.
        $geocodingUrl = 'https://geocoding-api.open-meteo.com/v1/search?'
            . http_build_query([
                'name' => $city,
                'count' => 5,
                'language' => 'en',
                'format' => 'json'
            ]);

        $geocodingData = getApiJson($geocodingUrl);
        $results = $geocodingData['results'] ?? null;
        $place = is_array($results) ? ($results[0] ?? null) : null;

        if (!is_array($place) ||
            !is_numeric($place['latitude'] ?? null) ||
            !is_numeric($place['longitude'] ?? null)) {
            $error = 'We could not locate that city right now. Check the spelling, add a state or country, and try again.';
        } else {
            $latitude = (float) $place['latitude'];
            $longitude = (float) $place['longitude'];
            $locationLabel = placeLabel($place, $city);

            // Collect other valid matches for the "Not the right place?" list.
            foreach (array_slice($results, 1) as $other) {
                if (is_array($other) &&
                    is_numeric($other['latitude'] ?? null) &&
                    is_numeric($other['longitude'] ?? null)) {
                    $otherMatches[] = [
                        'label' => placeLabel($other, $city),
                        'lat' => (float) $other['latitude'],
                        'lon' => (float) $other['longitude']
                    ];
                }
            }
        }
    }
}

// STEP 3: Use the coordinates to request current weather.
if ($error === '' && $latitude !== null && $longitude !== null) {
    $weatherUrl = 'https://api.open-meteo.com/v1/forecast?'
        . http_build_query([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m',
            'temperature_unit' => $unit,
            'wind_speed_unit' => $windUnit
        ]);

    $weatherData = getApiJson($weatherUrl);
    $current = $weatherData['current'] ?? null;

    if (!is_array($current) ||
        !is_numeric($current['temperature_2m'] ?? null) ||
        !is_numeric($current['apparent_temperature'] ?? null) ||
        !is_numeric($current['relative_humidity_2m'] ?? null) ||
        !is_numeric($current['wind_speed_10m'] ?? null)) {
        $error = 'Weather data is temporarily unavailable. Please try again later.';
    } else {
        $temperature = (float) $current['temperature_2m'];
        $feelsLike = (float) $current['apparent_temperature'];
        $humidity = (float) $current['relative_humidity_2m'];
        $windSpeed = (float) $current['wind_speed_10m'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weather Lookup Result | CIS 047</title>
    <style>
        :root {
            --bg: #eef4f7;
            --ink: #15303d;
            --muted: #3f5a68;
            --panel: #ffffff;
            --accent: #0b5c7a;
            --line: #b9cdd8;
            --error-bg: #fdecea;
            --error-ink: #8a1c13;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.6;
        }
        main { max-width: 40rem; margin: 0 auto; padding: 2.5rem 1.25rem; }
        h1 { font-size: 2rem; line-height: 1.2; margin: 0 0 1.25rem; }
        a { color: var(--accent); }
        .readings {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
            gap: 0.75rem;
            margin: 0;
        }
        .reading {
            background: var(--panel);
            border: 2px solid var(--line);
            border-radius: 0.5rem;
            padding: 0.9rem 1rem;
        }
        .reading dt { color: var(--muted); font-size: 0.95rem; }
        .reading dd { margin: 0.15rem 0 0; font-size: 1.75rem; font-weight: bold; }
        .error {
            background: var(--error-bg);
            color: var(--error-ink);
            border: 2px solid var(--error-ink);
            border-radius: 0.5rem;
            padding: 0.9rem 1rem;
        }
        .matches { margin-top: 2rem; }
        .matches h2 { font-size: 1.15rem; margin-bottom: 0.4rem; }
        .matches ul { list-style: none; padding: 0; margin: 0; }
        .matches li { margin-bottom: 0.4rem; }
        .matches button {
            font: inherit;
            background: none;
            border: 0;
            padding: 0.25rem 0;
            color: var(--accent);
            text-decoration: underline;
            cursor: pointer;
            text-align: left;
        }
        :focus-visible { outline: 3px solid #e08a00; outline-offset: 2px; }
        .back { margin-top: 2rem; }
        small { color: var(--muted); }
        @media (max-width: 30rem) { h1 { font-size: 1.6rem; } }
    </style>
</head>
<body>
    <main>
        <?php if ($error !== ''): ?>
            <h1>Weather Lookup</h1>
            <p class="error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php else: ?>
            <!-- STEP 4: Output the API data safely as HTML. -->
            <h1>Weather for <?php echo htmlspecialchars($locationLabel, ENT_QUOTES, 'UTF-8'); ?></h1>
            <dl class="readings">
                <div class="reading">
                    <dt>Temperature</dt>
                    <dd><?php echo number_format($temperature, 1) . $tempSymbol; ?></dd>
                </div>
                <div class="reading">
                    <dt>Feels like</dt>
                    <dd><?php echo number_format($feelsLike, 1) . $tempSymbol; ?></dd>
                </div>
                <div class="reading">
                    <dt>Relative humidity</dt>
                    <dd><?php echo number_format($humidity, 0); ?>%</dd>
                </div>
                <div class="reading">
                    <dt>Wind speed</dt>
                    <dd><?php echo number_format($windSpeed, 1) . ' ' . $windLabel; ?></dd>
                </div>
            </dl>

            <?php if (count($otherMatches) > 0): ?>
                <section class="matches" aria-labelledby="matches-heading">
                    <h2 id="matches-heading">Not the right place? Try another match</h2>
                    <ul>
                        <?php foreach ($otherMatches as $match): ?>
                            <li>
                                <form action="weather.php" method="post">
                                    <input type="hidden" name="pick_lat" value="<?php echo htmlspecialchars((string) $match['lat'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="pick_lon" value="<?php echo htmlspecialchars((string) $match['lon'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="pick_label" value="<?php echo htmlspecialchars($match['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="unit" value="<?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit"><?php echo htmlspecialchars($match['label'], ENT_QUOTES, 'UTF-8'); ?></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <p><small>
                Weather data by <a href="https://open-meteo.com/">Open-Meteo.com</a>
                (<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>).
                Location information based on GeoNames.
            </small></p>
        <?php endif; ?>
        <p class="back"><a href="weather.html">Search another city</a></p>
    </main>
</body>
</html>