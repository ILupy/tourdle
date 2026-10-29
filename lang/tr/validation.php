<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Doğrulama Mesajları
    |--------------------------------------------------------------------------
    */

    'accepted' => ':Attribute kabul edilmelidir.',
    'active_url' => ':Attribute geçerli bir bağlantı olmalıdır.',
    'after' => ':Attribute, :date tarihinden sonra olmalıdır.',
    'after_or_equal' => ':Attribute, :date tarihi ya da sonrası olmalıdır.',
    'alpha' => ':Attribute sadece harflerden oluşmalıdır.',
    'alpha_dash' => ':Attribute sadece harf, rakam, tire ve alt çizgi içerebilir.',
    'alpha_num' => ':Attribute sadece harf ve rakamlardan oluşmalıdır.',
    'array' => ':Attribute bir liste olmalıdır.',
    'before' => ':Attribute, :date tarihinden önce olmalıdır.',
    'before_or_equal' => ':Attribute, :date tarihi ya da öncesi olmalıdır.',
    'between' => [
        'array' => ':Attribute :min ile :max arasında öğe içermelidir.',
        'file' => ':Attribute :min ile :max kilobayt arasında olmalıdır.',
        'numeric' => ':Attribute :min ile :max arasında olmalıdır.',
        'string' => ':Attribute :min ile :max karakter arasında olmalıdır.',
    ],
    'boolean' => ':Attribute doğru ya da yanlış olmalıdır.',
    'confirmed' => ':Attribute tekrarı eşleşmiyor.',
    'current_password' => 'Şifre hatalı.',
    'date' => ':Attribute geçerli bir tarih olmalıdır.',
    'date_format' => ':Attribute :format biçiminde olmalıdır.',
    'different' => ':Attribute ile :other farklı olmalıdır.',
    'digits' => ':Attribute :digits haneli olmalıdır.',
    'digits_between' => ':Attribute :min ile :max hane arasında olmalıdır.',
    'email' => ':Attribute geçerli bir e-posta adresi olmalıdır.',
    'enum' => 'Seçilen :attribute geçersiz.',
    'exists' => 'Seçilen :attribute geçersiz.',
    'filled' => ':Attribute boş bırakılamaz.',
    'gt' => [
        'numeric' => ':Attribute :value değerinden büyük olmalıdır.',
        'string' => ':Attribute :value karakterden uzun olmalıdır.',
    ],
    'gte' => [
        'numeric' => ':Attribute en az :value olmalıdır.',
        'string' => ':Attribute en az :value karakter olmalıdır.',
    ],
    'in' => 'Seçilen :attribute geçersiz.',
    'integer' => ':Attribute bir tam sayı olmalıdır.',
    'lt' => [
        'numeric' => ':Attribute :value değerinden küçük olmalıdır.',
        'string' => ':Attribute :value karakterden kısa olmalıdır.',
    ],
    'lte' => [
        'numeric' => ':Attribute en fazla :value olmalıdır.',
        'string' => ':Attribute en fazla :value karakter olmalıdır.',
    ],
    'max' => [
        'array' => ':Attribute en fazla :max öğe içerebilir.',
        'file' => ':Attribute en fazla :max kilobayt olabilir.',
        'numeric' => ':Attribute en fazla :max olabilir.',
        'string' => ':Attribute en fazla :max karakter olabilir.',
    ],
    'min' => [
        'array' => ':Attribute en az :min öğe içermelidir.',
        'file' => ':Attribute en az :min kilobayt olmalıdır.',
        'numeric' => ':Attribute en az :min olmalıdır.',
        'string' => ':Attribute en az :min karakter olmalıdır.',
    ],
    'not_in' => 'Seçilen :attribute geçersiz.',
    'numeric' => ':Attribute bir sayı olmalıdır.',
    'password' => [
        'letters' => ':Attribute en az bir harf içermelidir.',
        'mixed' => ':Attribute en az bir büyük ve bir küçük harf içermelidir.',
        'numbers' => ':Attribute en az bir rakam içermelidir.',
        'symbols' => ':Attribute en az bir sembol içermelidir.',
        'uncompromised' => 'Bu :attribute bir veri sızıntısında görülmüş. Lütfen başka bir :attribute seç.',
    ],
    'present' => ':Attribute alanı bulunmalıdır.',
    'regex' => ':Attribute biçimi geçersiz.',
    'required' => ':Attribute alanı zorunludur.',
    'required_if' => ':other :value olduğunda :attribute alanı zorunludur.',
    'required_with' => ':values varsa :attribute alanı zorunludur.',
    'same' => ':Attribute ile :other eşleşmelidir.',
    'size' => [
        'numeric' => ':Attribute :size olmalıdır.',
        'string' => ':Attribute :size karakter olmalıdır.',
    ],
    'string' => ':Attribute metin olmalıdır.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'url' => ':Attribute geçerli bir bağlantı olmalıdır.',

    /*
    |--------------------------------------------------------------------------
    | Özel Mesajlar ve Alan Adları
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'student_no' => [
            'regex' => 'Öğrenci numarası sadece rakamlardan oluşmalıdır.',
            'unique' => 'Bu öğrenci numarasıyla zaten bir hesap var.',
        ],
    ],

    'attributes' => [
        'student_no' => 'öğrenci numarası',
        'name_surname' => 'ad soyad',
        'department' => 'bölüm',
        'password' => 'şifre',
        'password_confirmation' => 'şifre tekrarı',
        'current_password' => 'mevcut şifre',
        'code' => 'kod',
        'recovery_code' => 'kurtarma kodu',
        'word' => 'kelime',
        'publishDate' => 'yayın tarihi',
        'hint' => 'ipucu',
        'translation' => 'Türkçesi',
        'example' => 'örnek cümle',
        'category' => 'kategori',
    ],

];
