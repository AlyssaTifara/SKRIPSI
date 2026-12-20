<?php

return [
    'required' => ':attribute wajib diisi.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'after_or_equal' => ':attribute harus setelah atau sama dengan :date.',
    'integer' => ':attribute harus berupa angka bulat.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'string' => ':attribute harus berupa teks.',
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'min' => [
        'numeric' => ':attribute minimal :min.',
    ],
    'attributes' => [
        'plot_id' => 'plot',
        'planted_at' => 'tanggal tanam',
        'expected_harvest_at' => 'perkiraan tanggal panen',
        'cultivation_system' => 'sistem budidaya',
        'harvested_at' => 'tanggal panen',
    ],
];