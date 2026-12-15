<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Under Maintenance</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            color: #fff;
            overflow: hidden;
        }

        /* Animated background circles */
        .bg-circles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .bg-circles span {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            animation: float 15s infinite;
        }

        .bg-circles span:nth-child(1) {
            width: 300px; height: 300px;
            top: 10%; left: 10%;
            animation-delay: 0s;
            animation-duration: 20s;
        }
        .bg-circles span:nth-child(2) {
            width: 200px; height: 200px;
            top: 60%; left: 70%;
            animation-delay: 2s;
            animation-duration: 17s;
        }
        .bg-circles span:nth-child(3) {
            width: 150px; height: 150px;
            top: 30%; left: 80%;
            animation-delay: 4s;
            animation-duration: 22s;
        }
        .bg-circles span:nth-child(4) {
            width: 250px; height: 250px;
            top: 70%; left: 20%;
            animation-delay: 1s;
            animation-duration: 18s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); opacity: 0.3; }
            50% { transform: translateY(-80px) rotate(180deg); opacity: 0.08; }
        }

        .container {
            text-align: center;
            z-index: 1;
            padding: 40px 20px;
            max-width: 650px;
        }

        /* Gear Icon Animation */
        .icon-wrapper {
            margin-bottom: 30px;
        }

        .gear-icon {
            display: inline-block;
            animation: spin 4s linear infinite;
        }

        .gear-icon svg {
            width: 100px;
            height: 100px;
            fill: #f9d423;
            filter: drop-shadow(0 0 20px rgba(249, 212, 35, 0.4));
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        h1 {
            font-size: 3rem;
            margin-bottom: 10px;
            background: linear-gradient(to right, #f9d423, #ff4e50);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .subtitle {
            font-size: 1.3rem;
            color: #b8b8d4;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .divider {
            width: 80px;
            height: 4px;
            background: linear-gradient(to right, #f9d423, #ff4e50);
            margin: 0 auto 30px;
            border-radius: 2px;
        }

        .message {
            font-size: 1rem;
            color: #9494b8;
            line-height: 1.8;
            margin-bottom: 40px;
        }

        /* Progress Bar */
        .progress-container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            height: 8px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            width: 65%;
            background: linear-gradient(to right, #f9d423, #ff4e50);
            border-radius: 50px;
            animation: progress 2s ease-in-out infinite;
        }

        @keyframes progress {
            0% { width: 30%; }
            50% { width: 75%; }
            100% { width: 30%; }
        }

        .progress-text {
            font-size: 0.85rem;
            color: #7a7a9e;
            margin-top: 10px;
            margin-bottom: 30px;
        }

        /* Countdown Timer */
        .countdown {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 40px;
        }

        .countdown-item {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 20px 15px;
            min-width: 80px;
            transition: transform 0.3s;
        }

        .countdown-item:hover {
            transform: translateY(-5px);
            border-color: rgba(249, 212, 35, 0.3);
        }

        .countdown-number {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(to bottom, #fff, #b8b8d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .countdown-label {
            font-size: 0.75rem;
            color: #7a7a9e;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-top: 5px;
        }

        /* Notify Form */
        .notify-form {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .notify-form input[type="email"] {
            padding: 14px 24px;
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            font-size: 1rem;
            width: 280px;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .notify-form input[type="email"]::placeholder {
            color: #7a7a9e;
        }

        .notify-form input[type="email"]:focus {
            border-color: #f9d423;
            box-shadow: 0 0 20px rgba(249, 212, 35, 0.15);
        }

        .notify-form button {
            padding: 14px 32px;
            border: none;
            border-radius: 50px;
            background: linear-gradient(135deg, #f9d423, #ff4e50);
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .notify-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(255, 78, 80, 0.3);
        }

        /* Social Links */
        .social-links {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .social-links a {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #b8b8d4;
            text-decoration: none;
            font-size: 1.2rem;
            transition: all 0.3s;
        }

        .social-links a:hover {
            background: rgba(249, 212, 35, 0.15);
            border-color: #f9d423;
            color: #f9d423;
            transform: translateY(-3px);
        }

        .footer-text {
            margin-top: 40px;
            font-size: 0.8rem;
            color: #5a5a7e;
        }

        /* Responsive */
        @media (max-width: 600px) {
            h1 { font-size: 2rem; }
            .subtitle { font-size: 1.1rem; }
            .countdown { gap: 10px; }
            .countdown-item { min-width: 65px; padding: 15px 10px; }
            .countdown-number { font-size: 1.5rem; }
            .notify-form input[type="email"] { width: 100%; }
        }
    </style>
</head>
<body>

    <!-- Background Circles -->
    <div class="bg-circles">
        <span></span>
        <span></span>
        <span></span>
        <span></span>
    </div>

    <div class="container">

        <!-- Gear Icon -->
        <div class="icon-wrapper">
            <div class="gear-icon">
                <svg viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg">
                    <path d="M495.9 166.6c3.2 8.7 .5 18.4-6.4 24.6l-43.3 39.4c1.1 8.3 1.7 16.8 1.7 25.4s-.6 17.1-1.7 25.4l43.3 39.4c6.9 6.2 9.6 15.9 6.4 24.6c-4.4 11.9-9.7 23.3-15.8 34.3l-4.7 8.1c-6.6 11-14 21.4-22.1 31.2c-5.9 7.2-15.7 9.6-24.5 6.8l-55.7-17.7c-13.4 10.3-28.2 18.9-44 25.4l-12.5 57.1c-2 9.1-9 16.3-18.2 17.8c-13.8 2.3-28 3.5-42.5 3.5s-28.7-1.2-42.5-3.5c-9.2-1.5-16.2-8.7-18.2-17.8l-12.5-57.1c-15.8-6.5-30.6-15.1-44-25.4L83.1 425.9c-8.8 2.8-18.6 .3-24.5-6.8c-8.1-9.8-15.5-20.2-22.1-31.2l-4.7-8.1c-6.1-11-11.4-22.4-15.8-34.3c-3.2-8.7-.5-18.4 6.4-24.6l43.3-39.4C64.6 273.1 64 264.6 64 256s.6-17.1 1.7-25.4L22.4 191.2c-6.9-6.2-9.6-15.9-6.4-24.6c4.4-11.9 9.7-23.3 15.8-34.3l4.7-8.1c6.6-11 14-21.4 22.1-31.2c5.9-7.2 15.7-9.6 24.5-6.8l55.7 17.7c13.4-10.3 28.2-18.9 44-25.4l12.5-57.1c2-9.1 9-16.3 18.2-17.8C227.3 1.2 241.5 0 256 0s28.7 1.2 42.5 3.5c9.2 1.5 16.2 8.7 18.2 17.8l12.5 57.1c15.8 6.5 30.6 15.1 44 25.4l55.7-17.7c8.8-2.8 18.6-.3 24.5 6.8c8.1 9.8 15.5 20.2 22.1 31.2l4.7 8.1c6.1 11 11.4 22.4 15.8 34.3zM256 336a80 80 0 1 0 0-160 80 80 0 1 0 0 160z"/>
                </svg>
            </div>
        </div>

        <h1>Under Maintenance</h1>
        <p class="subtitle">We're making things better for you!</p>

        <div class="divider"></div>

        <p class="message">
            Our website is currently undergoing scheduled maintenance.<br>
            We're working hard to improve your experience and will be back shortly.<br>
            Thank you for your patience! 🙏
        </p>

        <!-- Progress Bar -->
        <div class="progress-container">
            <div class="progress-bar"></div>
        </div>
        <p class="progress-text">Work in progress...</p>

        <!-- Countdown Timer -->
        <div class="countdown">
            <div class="countdown-item">
                <div class="countdown-number" id="hours">02</div>
                <div class="countdown-label">Hours</div>
            </div>
            <div class="countdown-item">
                <div class="countdown-number" id="minutes">34</div>
                <div class="countdown-label">Minutes</div>
            </div>
            <div class="countdown-item">
                <div class="countdown-number" id="seconds">56</div>
                <div class="countdown-label">Seconds</div>
            </div>
        </div>

        <!-- Notify Form -->
        <form class="notify-form" onsubmit="handleSubmit(event)">
            <input type="email" placeholder="Enter your email" required>
            <button type="submit">Notify Me</button>
        </form>

        <!-- Social Links -->
        <div class="social-links">
            <a href="#" title="Twitter">✕</a>
            <a href="#" title="Facebook">f</a>
            <a href="#" title="Instagram">📷</a>
            <a href="#" title="LinkedIn">in</a>
        </div>

        <p class="footer-text">© 2025 Your Company. All rights reserved.</p>
    </div>

    <script>
        // Countdown Timer (set your target time here - 3 hours from now)
        const targetTime = new Date().getTime() + 3 * 60 * 60 * 1000;

        function updateCountdown() {
            const now = new Date().getTime();
            const diff = targetTime - now;

            if (diff <= 0) {
                document.getElementById('hours').textContent = '00';
                document.getElementById('minutes').textContent = '00';
                document.getElementById('seconds').textContent = '00';
                return;
            }

            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);

            document.getElementById('hours').textContent = String(hours).padStart(2, '0');
            document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
            document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');
        }

        setInterval(updateCountdown, 1000);
        updateCountdown();

        // Form handler
        function handleSubmit(e) {
            e.preventDefault();
            const email = e.target.querySelector('input').value;
            alert(`Thank you! We'll notify ${email} when we're back online.`);
            e.target.querySelector('input').value = '';
        }
    </script>
</body>
</html>