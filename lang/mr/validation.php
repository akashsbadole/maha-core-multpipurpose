<?php

// Marathi overrides for the rules this app uses. Run `php artisan lang:publish`
// once so any other rule falls back to the English text instead of showing a key.
return [
    'required' => ':attribute आवश्यक आहे.',
    'string' => ':attribute मजकूर स्वरूपात असावे.',
    'numeric' => ':attribute हा आकडा असावा.',
    'integer' => ':attribute पूर्णांक असावा.',
    'array' => ':attribute योग्य स्वरूपात नाही.',
    'date' => ':attribute वैध तारीख नाही.',
    'in' => 'निवडलेले :attribute अवैध आहे.',
    'exists' => 'निवडलेले :attribute अवैध आहे.',
    'unique' => 'हे :attribute आधीच वापरात आहे.',
    'confirmed' => ':attribute जुळत नाही.',
    'size' => [
        'string' => ':attribute नेमके :size अक्षरांचे असावे.',
    ],
    'min' => [
        'numeric' => ':attribute किमान :min असावे.',
        'string' => ':attribute किमान :min अक्षरांचे असावे.',
        'array' => ':attribute मध्ये किमान :min नोंदी असाव्यात.',
    ],
    'max' => [
        'numeric' => ':attribute :max पेक्षा जास्त नसावे.',
        'string' => ':attribute :max अक्षरांपेक्षा जास्त नसावे.',
        'array' => ':attribute मध्ये :max पेक्षा जास्त नोंदी नसाव्यात.',
    ],
    'between' => [
        'numeric' => ':attribute :min ते :max च्या दरम्यान असावे.',
    ],
    'gt' => [
        'numeric' => ':attribute :value पेक्षा जास्त असावे.',
    ],
    'after_or_equal' => ':attribute हे :date या तारखेनंतर किंवा त्याच दिवशी असावे.',
    'before_or_equal' => ':attribute हे :date या तारखेपूर्वी किंवा त्याच दिवशी असावे.',

    'attributes' => [
        'phone' => 'मोबाईल नंबर',
        'password' => 'पासवर्ड',
        'name' => 'नाव',
        'business_name' => 'व्यवसायाचे नाव',
        'business_type' => 'व्यवसायाचा प्रकार',
        'address' => 'पत्ता',
        'gstin' => 'GSTIN',
        'opening_balance' => 'सुरुवातीची रक्कम',
        'notes' => 'टिपा',
        'party_id' => 'ग्राहक',
        'issue_date' => 'बिल तारीख',
        'due_date' => 'देय तारीख',
        'lines' => 'बिलाच्या ओळी',
        'lines.*.description' => 'तपशील',
        'lines.*.qty' => 'संख्या',
        'lines.*.rate' => 'दर',
        'lines.*.gst_rate' => 'GST %',
        'amount' => 'रक्कम',
        'method' => 'पद्धत',
        'paid_on' => 'प्राप्त तारीख',
        'reference' => 'संदर्भ क्र.',
        'invoice_id' => 'बिल',
    ],
];
