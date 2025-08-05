<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Questionnaire</title>
    <link href="https://fonts.googleapis.com/css2?family=Arial:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 14px;
            color: #1F2937;
            background-color: white;
            margin: 0;
            padding: 0;
        }

        .hero {
            height: 13rem;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            padding: 0 2.5rem;
            color: white;
        }

        .container {
            padding: 2rem 2.5rem 10rem 2.5rem;
        }

        .banner {
            position: relative;
            background-color: white;
            border-radius: 0.375rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .banner svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        .banner-content {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 1.5rem;
            gap: 1rem;
            text-align: center;
        }

        .banner-content img {
            height: 2.25rem;
        }

        .divider {
            border: 2px solid #17576E;
            border-radius: 0.375rem;
            margin: 1rem 0;
        }

        .section-title {
            color: #0C8160;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .border-box {
            border: 1px solid #D1D5DB;
            border-radius: 0.375rem;
            padding: 0.5rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-label input[type="checkbox"] {
            appearance: none;
            width: 1rem;
            height: 1rem;
            border: 1px solid #D1D5DB;
            border-radius: 0.25rem;
            position: relative;
            background-color: white;
        }

        .checkbox-label input[type="checkbox"]:checked::before {
            content: "\2713";
            position: absolute;
            top: -2px;
            left: 2px;
            font-size: 12px;
            color: white;
            background-color: #0C8160;
            padding: 0;
            width: 1rem;
            height: 1rem;
            text-align: center;
        }

        .radio-group {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .nested {
            margin-left: 1.5rem;
            margin-top: 0.75rem;
        }

        footer {
            background: linear-gradient(to right, #17576E, #7CBDAD);
            color: white;
            font-size: 12px;
            font-family: 'Arial', sans-serif;
            padding: 2rem 2.5rem;
        }

        .footer-section {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            font-weight: 500;
        }

        .footer-links li:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="hero" style="background-image: url('{{ url('assets/images/meeting.jpg') }}')">
        <div class="hero-overlay">
            <div>
                <h1 style="font-size: 1.875rem; font-weight: bold;">Questionnaire</h1>
                <p style="margin-top: 0.5rem; max-width: 40rem;">
                    Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                    menjawab beberapa pertanyaan sederhana.
                </p>
            </div>
        </div>
    </div>
    <div class="container">
        
    </div>
</body>

</html>
