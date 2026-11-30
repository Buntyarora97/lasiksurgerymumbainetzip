<?php
declare(strict_types=1);

final class Doctor
{
    public static function all(): array
    {
        if (Database::connection()) {
            $rows = Database::all("SELECT d.*, m.filename AS portrait, m.approval_status AS portrait_approval FROM doctors d LEFT JOIN media_assets m ON m.id = d.portrait_media_id AND m.approval_status = 'approved' WHERE d.status = 'published' ORDER BY d.id");
            if ($rows) return $rows;
            $stored = (int)(Database::fetch('SELECT COUNT(*) AS n FROM doctors')['n'] ?? 0);
            if ($stored > 0) return [];
        }
        return [
            ['slug' => 'dr-shraddha-sureka', 'name' => 'Dr. Shraddha Sureka', 'specialty' => 'Cornea & Refractive Surgery Specialist', 'description' => 'Focused on refractive suitability, corneal health and personalised treatment discussions.', 'portrait' => 'dr-shraddha-sureka.webp'],
            ['slug' => 'dr-rohit-modi', 'name' => 'Dr. Rohit Modi', 'specialty' => 'Ophthalmologist · Retina & Comprehensive Eye Care', 'description' => 'Broader eye-health assessment with an ophthalmology and retina focus.', 'portrait' => 'dr-rohit-modi.webp']
        ];
    }
}
