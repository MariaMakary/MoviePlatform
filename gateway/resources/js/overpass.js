const ENDPOINT = 'https://overpass-api.de/api/interpreter';
const TIMEOUT_MS = 25000;

export async function findCinemas([lat, lng], radius, signal) {
    const query = `[out:json][timeout:20];nwr["amenity"="cinema"](around:${radius},${lat},${lng});out center tags;`;

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);
    signal.addEventListener('abort', () => controller.abort(), { once: true });

    try {
        const response = await fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ data: query }),
            signal: controller.signal,
        });

        if (!response.ok) {
            throw new Error(`Overpass answered ${response.status}`);
        }

        const json = await response.json();

        if (json.remark?.includes('error')) {
            throw new Error(json.remark);
        }

        return json.elements.map(toCinema).filter(Boolean);
    } finally {
        clearTimeout(timer);
    }
}

function toCinema(element) {
    const lat = element.lat ?? element.center?.lat;
    const lng = element.lon ?? element.center?.lon;

    if (lat === undefined || lng === undefined) {
        return null;
    }

    const tags = element.tags ?? {};

    return {
        id: `${element.type}/${element.id}`,
        name: tags['name:en'] ?? tags.name ?? 'Unnamed cinema',
        address: address(tags),
        position: [lat, lng],
    };
}

function address(tags) {
    if (tags['addr:full']) {
        return tags['addr:full'];
    }

    const street = [tags['addr:housenumber'], tags['addr:street']].filter(Boolean).join(' ');
    const parts = [street, tags['addr:suburb'] ?? tags['addr:place'], tags['addr:city']].filter(Boolean);

    return parts.length ? [...new Set(parts)].join(', ') : null;
}
