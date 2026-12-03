<?php

namespace App\Support;

/** Static content for the public website. Photos are Unsplash placeholders; replace with your own. */
class Site
{
    public static function photo(string $id, int $w = 1600, int $h = 0): string
    {
        return "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w={$w}".($h ? "&h={$h}" : '').'&q=75';
    }

    public static function slides(): array
    {
        return [
            [
                'photo' => '1542296332-2e4473faf563',
                'eyebrow' => 'Air Freight',
                'title' => 'Fast cargo,<br><span class="text-brand-500">delivered on time</span>',
                'text' => 'Priority air freight for urgent shipments, with every milestone tracked from pickup to doorstep.',
                'cta' => ['Explore air freight', 'services.show', 'air-freight'],
            ],
            [
                'photo' => '1578575437130-527eed3abbec',
                'eyebrow' => 'Sea Freight',
                'title' => 'Ship more,<br><span class="text-brand-500">spend less</span>',
                'text' => 'Full and shared container loads on major trade lanes, with customs handled for you.',
                'cta' => ['Explore sea freight', 'services.show', 'sea-freight'],
            ],
            [
                'photo' => '1519003722824-194d4455a60c',
                'eyebrow' => 'Land Freight & Courier',
                'title' => 'From our branch<br><span class="text-brand-500">to their front door</span>',
                'text' => 'Same-city courier and long-haul trucking, with cash-on-delivery collection and fast merchant payouts.',
                'cta' => ['Explore land freight', 'services.show', 'land-freight'],
            ],
        ];
    }

    public static function services(): array
    {
        return [
            'air-freight' => [
                'title' => 'Air Freight',
                'photo' => '1436491865332-7a61a109cc05',
                'icon' => 'M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5',
                'summary' => 'Time-critical cargo flown on scheduled and charter flights, door to door.',
                'intro' => 'When it has to arrive tomorrow, air freight is the answer. We book capacity on scheduled carriers and charters, prepare your paperwork, and hand over to our own riders at the destination for final delivery.',
                'features' => ['Next-flight-out and express options', 'Dangerous goods and temperature-controlled handling', 'Customs clearance and documentation', 'Airport-to-door delivery by our riders'],
                'stats' => ['24–72h', 'typical transit'],
            ],
            'sea-freight' => [
                'title' => 'Sea Freight',
                'photo' => '1578575437130-527eed3abbec',
                'icon' => 'M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418',
                'summary' => 'Full (FCL) and shared (LCL) container shipping at the lowest cost per kilo.',
                'intro' => 'Sea freight is the most economical way to move volume. We consolidate smaller shipments into shared containers, book full containers for larger loads, and manage the port, customs and inland legs end to end.',
                'features' => ['FCL and LCL container options', 'Port-to-port or door-to-door', 'Cargo insurance on request', 'Milestone updates at every port call'],
                'stats' => ['40%', 'lower cost than air'],
            ],
            'warehousing' => [
                'title' => 'Warehousing',
                'photo' => '1553413077-190dd305871c',
                'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
                'summary' => 'Secure storage, pick-and-pack and same-day dispatch from our branch network.',
                'intro' => 'Store your stock with us and we ship it the moment an order comes in. Our branches double as fulfilment hubs, so parcels go straight from shelf to rider without an extra hand-off.',
                'features' => ['Short- and long-term storage', 'Pick, pack and labelling', 'Stock counts and inventory reports', 'Same-day dispatch from every branch'],
                'stats' => ['24/7', 'monitored facilities'],
            ],
            'land-freight' => [
                'title' => 'Land Freight',
                'photo' => '1601584115197-04ecc0da31d7',
                'icon' => 'M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
                'summary' => 'Same-city courier, intercity trucking and cash-on-delivery for online sellers.',
                'intro' => 'Our riders and trucks cover the last mile and the long haul. Merchants book parcels online, we pick them up, and customers follow every step with SMS and email updates. Collected cash is paid out on a regular cycle.',
                'features' => ['Doorstep pickup and same-day city delivery', 'Full and part truckloads between cities', 'Cash-on-delivery with fast merchant payouts', 'Live event tracking and SMS alerts'],
                'stats' => ['Same day', 'city delivery'],
            ],
        ];
    }

    public static function testimonials(): array
    {
        return [
            ['Since moving our deliveries to Delix, "where is my order?" calls have almost stopped. Customers get a text at every step.', 'Amara Okafor', 'Founder, online fashion store', '1494790108377-be9c29b29330'],
            ['The payout statements line up with our sales to the cent. Reconciling COD used to take a day; now it takes minutes.', 'Daniel Reyes', 'Operations lead, electronics retailer', '1500648767791-00dcc994a43e'],
            ['We import by sea and deliver by road, and Delix handles both legs. One partner, one tracking number.', 'Mei Lin', 'Supply manager, home goods brand', '1438761681033-6461ffad8d80'],
        ];
    }
}
