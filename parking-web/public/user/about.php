<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';

require_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>About Us</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body {
      margin: 0;
      font-family: 'Inter', sans-serif;
      background: linear-gradient(145deg, #0d1b2a, #182038);
      color: #e0f7ff;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }

    .about-container {
      max-width: 700px;
      width: 100%;
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-radius: 16px;
      padding: 40px 30px;
      box-shadow: 0 0 20px rgba(0,255,247,0.2);
      position: relative;
      overflow: hidden;
    }

    .about-container::before {
      content: '';
      position: absolute;
      top: -80px;
      right: -80px;
      width: 250px;
      height: 250px;
      background: radial-gradient(circle, rgba(0,255,247,0.15), transparent 70%);
      border-radius: 50%;
      z-index: 0;
    }

    .about-container * {
      position: relative;
      z-index: 1;
    }

    h1 {
      font-size: 2.2rem;
      margin-bottom: 20px;
      background: linear-gradient(90deg, #00fff7, #00aaff);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      font-weight: 700;
    }

    p {
      margin-bottom: 15px;
      font-size: 1rem;
      line-height: 1.6;
      color: #cceeff;
    }

    ul {
      padding-left: 20px;
      margin-bottom: 20px;
    }

    ul li {
      margin-bottom: 10px;
      color: #b9e9f9;
    }

    a.button-link {
      display: inline-block;
      margin-top: 20px;
      background: #00fff7;
      color: #0d1b2a;
      text-decoration: none;
      padding: 10px 20px;
      border-radius: 10px;
      font-weight: bold;
      transition: all 0.3s ease;
    }

    a.button-link:hover {
      background: #00aaff;
      color: #fff;
      box-shadow: 0 0 10px #00fff7;
    }
  </style>
</head>
<body>
  <div class="about-container">
    <h1>About Smart Parking</h1>
    <p>Welcome to <strong>Smart Parking</strong>, your go-to solution for hassle-free parking slot reservations, built for both convenience and control.</p>
    <p>Our platform empowers users with:</p>
    <ul>
      <li>Real-time parking slot search and booking</li>
      <li>UPI-based secure payment integration</li>
      <li>Full booking lifecycle management — book, extend, cancel</li>
      <li>Detailed booking history and receipts</li>
      <li>Optional admin and manager portals for advanced management</li>
    </ul>
    <p>We're committed to simplifying urban parking with smart tech. Thank you for using our system!</p>
    <a class="button-link" href="home.php">← Back to Home</a>
  </div>
</body>
</html>
