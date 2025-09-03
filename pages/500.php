<?php
// مسح أي جلسة موجودة

session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطأ في الخادم - نظام سماحة المحاسبي</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'cairo': ['Cairo', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="font-cairo min-h-screen relative overflow-hidden">
    <!-- الخلفية -->
    <div class="fixed inset-0 z-0">
        <img src="../assets/bg.png" alt="خلفية" class="w-full h-full object-cover brightness-75">
    </div>
    
    <!-- الحاوي الرئيسي -->
    <div class="relative z-10 min-h-screen flex flex-col items-center justify-center p-5">
        <!-- الشعار -->
        <div class="absolute top-8 z-20">
            <img src="../assets/logo.png" alt="شعار سماحة" class="h-20 w-auto drop-shadow-lg">
        </div>
        
        <!-- كارت الخطأ -->
        <div class="glass-card w-full max-w-md p-10 rounded-3xl text-center">
            <!-- أيقونة الخطأ -->
            <div class="mb-6">
                <i class="fas fa-exclamation-triangle text-6xl text-yellow-400 animate-pulse"></i>
            </div>
            
            <!-- رسالة الخطأ -->
            <h1 class="text-white text-2xl font-semibold mb-4">
                خطأ في الخادم
            </h1>
            
            <p class="text-white/80 mb-6">
                عذراً، حدث خطأ في الخادم. يرجى المحاولة مرة أخرى.
            </p>
            
            <!-- أزرار العمل -->
            <div class="space-y-4">
                <a href="../index.php?reset=1" 
                   class="block w-full bg-gradient-to-r from-purple-600 to-blue-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-purple-700 hover:to-blue-700 transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-home ml-2"></i>
                    العودة لصفحة تسجيل الدخول
                </a>
                
                <button onclick="window.location.reload()" 
                        class="block w-full bg-gradient-to-r from-gray-600 to-gray-700 text-white py-3 px-6 rounded-xl font-semibold hover:from-gray-700 hover:to-gray-800 transition-all duration-300">
                    <i class="fas fa-redo ml-2"></i>
                    إعادة تحميل الصفحة
                </button>
            </div>
        </div>
        
        <!-- معلومات إضافية -->
        <div class="mt-8 text-center">
            <p class="text-white/60 text-sm">
                إذا استمر الخطأ، يرجى التواصل مع الدعم الفني
            </p>
        </div>
    </div>
    
    <script>
        // إعادة توجيه تلقائي بعد 10 ثوان
        setTimeout(function() {
            window.location.href = '../index.php?reset=1';
        }, 10000);
    </script>
</body>
</html>