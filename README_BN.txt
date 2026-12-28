MiahSMS V5 Premium — Render Deployment Package

গুরুত্বপূর্ণ:
- MiahSMS_V5_Premium.php মূল আপলোড করা ফাইল; এর কোড অপরিবর্তিত রাখা হয়েছে।
- Dockerfile কনটেইনারের ভিতরে মূল PHP ফাইলটিকে index.php নামে চালায়। মূল ফাইলের নাম/কোড ZIP-এ অপরিবর্তিত আছে।
- Render-এ Persistent Disk ব্যবহার করার জন্য Starter (paid) Web Service blueprint নির্ধারিত।
- PHP কোডের নিজস্ব SQLite database /var/data-তে রাখার সেটিং করা আছে। Firebase সংযোগ এই প্যাকেজে যোগ করা হয়নি, কারণ আপনি কোড পরিবর্তন করতে নিষেধ করেছেন।

Deploy:
1. ZIP Extract করুন।
2. GitHub-এ একটি Private Repository খুলে ZIP-এর ভিতরের সব ফাইল আপলোড করুন।
3. Render Dashboard → New → Blueprint নির্বাচন করে ওই repository connect করুন। render.yaml blueprint-টি Web Service ও Persistent Disk তৈরি করার configuration দেয়.
4. Render Environment Variables-এ BOT_TOKEN_PREMIUM, API_KEY, SETUP_KEY, WEBHOOK_URL সেট করুন.
   - BOT_TOKEN_PREMIUM: Telegram bot token
   - API_KEY: MiahSMS API key
   - SETUP_KEY: নতুন, শক্তিশালী secret (default value ব্যবহার করবেন না)
   - WEBHOOK_URL: Deploy শেষে https://YOUR-SERVICE.onrender.com/ দিন
   - DB_FILE: /var/data/miahsms_premium_database.sqlite (render.yaml-এ নির্ধারিত)
5. Deploy শেষ হলে setup চালু করতে ব্রাউজারে খুলুন:
   https://YOUR-SERVICE.onrender.com/?do=setup&key=YOUR_SETUP_KEY
6. Status দেখতে:
   https://YOUR-SERVICE.onrender.com/?do=info&key=YOUR_SETUP_KEY
7. OTP monitoring cron প্রতি মিনিটে চালাতে external scheduler (যেমন cron-job.org) দিয়ে এই URL প্রতি মিনিটে GET করুন:
   https://YOUR-SERVICE.onrender.com/?do=cron&key=YOUR_SETUP_KEY

সতর্কতা:
- আপনার আপলোড করা PHP ফাইলে credential fallback হিসেবে সরাসরি লেখা ছিল। ZIP-এ কোড অপরিবর্তিত বলে সেগুলোও রয়েছে। GitHub Repository অবশ্যই Private রাখুন এবং Render-এ Environment Variables-এ নতুন/সুরক্ষিত credentials দিন। Token প্রকাশিত হয়ে থাকলে BotFather থেকে revoke করে নতুন token নিন।
- Render Blueprint deploy-এর আগে Render-এ plan এবং Persistent Disk-এর খরচ/সুবিধা যাচাই করুন।
- এটি packaging; Render-এ বাস্তব deploy বা bot চালিয়ে পরীক্ষা করা হয়নি।
