<?php
class BloodCompatibility {
    private static $compatibility = [
        'O-'  => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
        'O+'  => ['O+', 'A+', 'B+', 'AB+'],
        'A-'  => ['A-', 'A+', 'AB-', 'AB+'],
        'A+'  => ['A+', 'AB+'],
        'B-'  => ['B-', 'B+', 'AB-', 'AB+'],
        'B+'  => ['B+', 'AB+'],
        'AB-' => ['AB-', 'AB+'],
        'AB+' => ['AB+'],
    ];

    public static function isCompatible(string $donorGroup, string $recipientGroup): bool {
        if (!isset(self::$compatibility[$donorGroup])) return false;
        return in_array($recipientGroup, self::$compatibility[$donorGroup]);
    }

    public static function getCompatibleDonors(string $recipientGroup): array {
        $donors = [];
        foreach (self::$compatibility as $donor => $recipients) {
            if (in_array($recipientGroup, $recipients)) {
                $donors[] = $donor;
            }
        }
        return $donors;
    }

    public static function getCompatibleRecipients(string $donorGroup): array {
        return self::$compatibility[$donorGroup] ?? [];
    }
}