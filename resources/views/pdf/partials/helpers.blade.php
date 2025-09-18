{{-- resources/views/pdf/partials/helpers.blade.php --}}
@php
    // Convert apapun ke array (Collection, JSON string, CSV string, array)
    $toArray = function ($maybe) {
        if ($maybe instanceof \Illuminate\Support\Collection) return $maybe->toArray();
        if (is_string($maybe)) {
            $t = trim($maybe);
            if ($t !== '' && in_array($t[0], ['[','{'] ?? [], true)) {
                $dec = json_decode($t, true);
                if (json_last_error() === JSON_ERROR_NONE) return (array) $dec;
            }
            return array_map('trim', explode(',', $maybe));
        }
        return is_array($maybe) ? $maybe : [];
    };

    $norm = fn($s) => strtolower(trim((string)$s));

    // Normalisasi Yes/No multi bahasa/format => $yes/$no
    $aliasYN = function ($s, $yes = 'yes', $no = 'no') {
        $x = strtolower(trim((string)$s));
        if (in_array($x, ['1','true','yes','y','iya','ya','setuju'], true)) return $yes;
        if (in_array($x, ['0','false','no','n','tidak','gak','enggak'], true)) return $no;
        return $x;
    };
@endphp
