<?php

namespace App\Services\Mcp;

use App\Models\BiolinkLink;
use App\Models\Event;
use App\Models\Extracurricular;
use App\Models\GuestBookEntry;
use App\Models\Setting;
use App\Models\Teacher;
use App\Services\Notification\TelegramLeadNotifier;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SchoolPublicTools
{
    /**
     * Return JSON Schema definitions for public school info & PPDB lead-capture tools.
     */
    public static function definitions(): array
    {
        return [
            [
                'name' => 'get_school_directory',
                'description' => 'Get public school information for CS/PPDB bots: school name, active extracurriculars, teachers/asatidz, upcoming agenda events, and official biolink/PPDB links.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'section' => [
                            'type' => 'string',
                            'enum' => ['all', 'extracurriculars', 'teachers', 'events', 'links'],
                            'description' => 'Optional section filter (default: all).',
                        ],
                        'unit' => [
                            'type' => 'string',
                            'description' => 'Optional unit filter for teachers (e.g. SDIT, SMPIT).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'create_guestbook_lead',
                'description' => 'Record a prospective parent (PPDB lead) inquiry from a CS/Grok/WA bot into the digital guestbook.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['name', 'phone', 'purpose'],
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Parent or visitor full name.'],
                        'phone' => ['type' => 'string', 'description' => 'WhatsApp / phone number.'],
                        'purpose' => ['type' => 'string', 'description' => 'Inquiry summary (e.g. Tanya biaya PPDB SDIT 2026).'],
                        'email' => ['type' => 'string', 'description' => 'Optional email address.'],
                        'institution' => ['type' => 'string', 'description' => 'Optional origin school/institution (e.g. TKIT Al-Falah).'],
                        'notes' => ['type' => 'string', 'description' => 'Optional extra context from the chat.'],
                    ],
                ],
            ],
        ];
    }

    public function getSchoolDirectory(array $args): array
    {
        $section = $args['section'] ?? 'all';
        $unit = isset($args['unit']) ? trim((string) $args['unit']) : '';

        $result = [
            'school' => [
                'name' => Schema::hasTable('settings') ? Setting::siteName() : config('app.name'),
                'tagline' => Schema::hasTable('settings') ? Setting::siteTagline() : '',
            ],
        ];

        if (($section === 'all' || $section === 'extracurriculars') && Schema::hasTable('extracurriculars')) {
            $result['extracurriculars'] = Extracurricular::where('is_active', true)
                ->orderBy('order')
                ->get(['id', 'title', 'category', 'badge', 'desc'])
                ->toArray();
        }

        if (($section === 'all' || $section === 'teachers') && Schema::hasTable('teachers')) {
            $query = Teacher::where('is_active', true)->orderBy('order');
            if ($unit !== '') {
                $query->where('unit', $unit);
            }
            $result['teachers'] = $query->get(['id', 'name', 'role', 'unit', 'bio'])->toArray();
        }

        if (($section === 'all' || $section === 'events') && Schema::hasTable('events')) {
            $result['upcoming_events'] = Event::where('start_time', '>=', now()->subDay())
                ->orderBy('start_time')
                ->limit(15)
                ->get(['id', 'title', 'type', 'start_time', 'end_time', 'location', 'description'])
                ->toArray();
        }

        if (($section === 'all' || $section === 'links') && Schema::hasTable('biolink_links')) {
            $result['official_links'] = BiolinkLink::where('is_active', true)
                ->orderBy('sort_order')
                ->limit(25)
                ->get()
                ->toArray();
        }

        return $result;
    }

    public function createGuestbookLead(array $args): array
    {
        $validator = Validator::make($args, [
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'purpose' => 'required|string|max:500',
            'email' => 'nullable|email|max:150',
            'institution' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            throw new \InvalidArgumentException($validator->errors()->first());
        }

        $data = $validator->validated();

        $entry = GuestBookEntry::create([
            'name' => $data['name'],
            'category' => 'PPDB / Calon Wali Santri',
            'institution' => $data['institution'] ?? null,
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'purpose' => $data['purpose'],
            'meet_with' => 'Panitia PPDB',
            'status' => 'pending',
            'admin_notes' => !empty($data['notes']) ? '[Bot Lead] ' . $data['notes'] : '[Bot Lead]',
            'check_in_at' => now(),
        ]);

        TelegramLeadNotifier::notifyNewLead($entry);

        return [
            'message' => 'Lead captured into digital guestbook.',
            'lead' => [
                'id' => $entry->id,
                'name' => $entry->name,
                'phone' => $entry->phone,
                'purpose' => $entry->purpose,
                'status' => $entry->status,
            ],
        ];
    }
}
