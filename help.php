<?php
session_start();
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>সাহায্য পৃষ্ঠা</title>
    <style>
        /* Global styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            direction: ltr;  /* Left-to-right for proper alignment */
            text-align: left;
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px;
        }

        h2, h3 {
            color: #4CAF50;
            margin-bottom: 10px;
        }

        p, li {
            font-size: 18px;
            line-height: 1.8;
            color: #333;
        }

        /* Unordered List */
        ul {
            list-style-type: none;
            padding-left: 0;
            margin: 20px 0;
        }

        li {
            margin: 15px 0;
        }

        /* Section styling */
        section {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        section h3 {
            margin-top: 0;
        }

        /* Back button styling */
        .back-button {
            background-color: #007bff;
            color: #fff;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 8px;
            display: inline-block;
            margin-top: 30px;
            font-size: 18px;
            cursor: pointer;
            text-align: center;
        }

        .back-button:hover {
            background-color: #0056b3;
        }

        /* Centering the main content */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>

    <div class="container">
        <h2>সিস্টেম ব্যবহার সংক্রান্ত নির্দেশিকা</h2>

        <section>
            <h3>শিক্ষক হিসেবে লগইন:</h3>
            <ul>
                <li>শিক্ষকরা তাদের ইউজারনেম এবং পাসওয়ার্ড ব্যবহার করে সিস্টেমে লগইন করবেন।</li>
                <li>লগইন করার পর, শিক্ষকের ড্যাশবোর্ডে তারা তাদের নির্ধারিত ক্লাসের শিক্ষার্থীদের উপস্থিতি দেখতে পারবেন।</li>
                <li>শিক্ষকরা ক্লাসের উপস্থিতি মাসিক, সাপ্তাহিক অথবা বার্ষিক ভিত্তিতে দেখতে এবং রিপোর্ট ডাউনলোড করতে পারবেন।</li>
            </ul>
        </section>

        <section>
            <h3>শিক্ষক ড্যাশবোর্ড:</h3>
            <ul>
                <li>শিক্ষকরা তাদের নির্ধারিত ক্লাসের সমস্ত শিক্ষার্থীর উপস্থিতি দেখতে পারবেন।</li>
                <li>উপস্থিতির স্ট্যাটাস দেখানো হবে (উপস্থিত, অনুপস্থিত, দেরিতে উপস্থিত)।</li>
                <li>শিক্ষকরা নির্দিষ্ট সময়ের জন্য (সপ্তাহ, মাস, বছর) রিপোর্ট ডাউনলোড করতে পারবেন।</li>
            </ul>
        </section>

        <section>
            <h3>শিক্ষক হিসেবে একটি ছাত্র খুঁজুন:</h3>
            <ul>
                <li>শিক্ষকরা রোল নাম্বার এবং সেকশন দিয়ে একটি নির্দিষ্ট ছাত্র খুঁজে বের করতে পারবেন।</li>
                <li>খুঁজে পাওয়ার পরে, ছাত্রের উপস্থিতি রিপোর্ট এবং স্ট্যাটাস দেখা যাবে।</li>
            </ul>
        </section>

        <section>
            <h3>শিক্ষার্থীদের লগইন:</h3>
            <ul>
                <li>শিক্ষার্থীরা তাদের ১২ ডিজিটের ID দিয়ে সিস্টেমে লগইন করবেন।</li>
                <li>লগইন করার পর, তারা তাদের নিজস্ব উপস্থিতি দেখতে পারবেন।</li>
                <li>শিক্ষার্থীরা তাদের উপস্থিতি ইতিহাস সাপ্তাহিক, মাসিক অথবা বার্ষিক ভিত্তিতে দেখতে এবং রিপোর্ট ডাউনলোড করতে পারবেন।</li>
            </ul>
        </section>

        <section>
            <h3>কীভাবে রিপোর্ট ডাউনলোড করবেন:</h3>
            <ul>
                <li>শিক্ষক এবং শিক্ষার্থীরা তাদের উপস্থিতি রিপোর্ট ডাউনলোড করতে পারবেন।</li>
                <li>রিপোর্টটি CSV ফাইল আকারে ডাউনলোড হবে।</li>
            </ul>
        </section>

        <section>
            <h3>যোগাযোগ:</h3>
            <ul>
                <li>যেকোনো সমস্যা বা প্রশ্নের জন্য, দয়া করে আমাদের সাপোর্ট টিমের সাথে যোগাযোগ করুন।</li>
            </ul>
        </section>

        <!-- Back to Dashboard link -->
        <a href="index.php" class="back-button">ড্যাশবোর্ডে ফিরে যান</a>
    </div>

</body>
</html>
