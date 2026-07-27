<?php
if(session_status() === PHP_SESSION_NONE) session_start();

// Redirect ke login jika belum login atau bukan user
if(!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header('Location: ../auth/login.php');
    exit;
}

// Jika role bukan 'user', redirect ke dashboard sesuai role
if(isset($_SESSION['role']) && $_SESSION['role'] !== 'pendaki') {
    if($_SESSION['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../auth/login.php');
    }
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SPK Gunung - User Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            pink: {
              50: '#fdf2f8',
              100: '#fce7f3',
              200: '#fbcfe8',
              300: '#f9a8d4',
              400: '#f472b6',
              500: '#ec4899',
              600: '#db2777',
              700: '#be185d',
              800: '#9d174d',
              900: '#831843',
            },
            teal: {
              50: '#f0fdfa',
              100: '#ccfbf1',
              200: '#99f6e4',
              300: '#5eead4',
              400: '#2dd4bf',
              500: '#14b8a6',
              600: '#0d9488',
              700: '#0f766e',
              800: '#115e59',
              900: '#134e4a',
            },
            cream: {
              50: '#fafaf9',
              100: '#f5f5f4',
              200: '#e7e5e4',
              300: '#d6d3d1',
              400: '#a8a29e',
              500: '#78716c',
              600: '#57534e',
              700: '#44403c',
              800: '#292524',
              900: '#1c1917',
            }
          }
        }
      }
    }
  </script>
  <style>
    body {
      background: linear-gradient(135deg, #fdf2f8 0%, #f0fdfa 100%);
      min-height: 100vh;
    }
    .card-hover {
      transition: all 0.3s ease;
    }
    .card-hover:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    .sidebar-link {
      transition: all 0.3s ease;
      border-left: 3px solid transparent;
    }
    .sidebar-link:hover, .sidebar-link.active {
      border-left-color: #14b8a6;
      background: linear-gradient(90deg, #f0fdfa 0%, #ffffff 100%);
    }
    .gradient-bg {
      background: linear-gradient(135deg, #ec4899 0%, #14b8a6 100%);
    }
    .nav-active {
      background: linear-gradient(135deg, #fce7f3 0%, #ccfbf1 100%);
      color: #0f766e;
      font-weight: 600;
    }
    .user-gradient-bg {
      background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%);
    }
  </style>
</head>
<body class="font-sans">
<!-- Sidebar untuk Mobile -->
<div id="mobile-sidebar" class="fixed inset-0 z-50 flex lg:hidden" style="display: none;">
  <div class="fixed inset-0 bg-black opacity-50" onclick="closeSidebar()"></div>
  <div class="relative w-64 bg-white shadow-xl">
    <div class="p-4 border-b border-cream-200">
      <div class="flex items-center">
      <button onclick="closeSidebar()" class="ml-auto text-gray-500 hover:text-gray-700">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
    <div class="p-4">
      <!-- MENU KHUSUS USER -->
      <a href="dashboard.php" class="sidebar-link flex items-center p-3 mb-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
 
        <span>Dashboard</span>
      </a>
      <a href="ranking.php" class="sidebar-link flex items-center p-3 mb-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'ranking.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
     
        <span>Peringkat</span>
      </a>
     
      <a href="detail_gunung.php" class="sidebar-link flex items-center p-3 mb-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'detail_gunung.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
      
        <span>Detail Gunung</span>
      </a>
      
      <!-- Sub-menu info -->
      <div class="mt-6 pt-4 border-t border-cream-200">
        <p class="text-xs text-gray-500 px-3 mb-2">INFORMASI</p>
        <a href="profile.php" class="sidebar-link flex items-center p-3 mb-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
         
          <span>Profil Saya</span>
        </a>
      </div>
      
      <!-- User info & logout -->
      <div class="mt-8 pt-4 border-t border-cream-200">
        <div class="flex items-center p-3 mb-3">
          <div class="w-8 h-8 rounded-full gradient-bg flex items-center justify-center text-white mr-3">
            <i class="fas fa-user"></i>
          </div>
          <div>
            <span class="font-medium block"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'User') ?></span>
            <span class="text-xs text-gray-500"><?= ucfirst($_SESSION['pengalaman'] ?? 'Pemula') ?></span>
          </div>
        </div>
        <a href="../auth/logout.php" class="flex items-center p-3 text-red-500 hover:bg-red-50 rounded-lg">
          <i class="fas fa-sign-out-alt w-5 mr-3"></i>
          <span>Keluar</span>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Navbar -->
<nav class="bg-white shadow-lg border-b border-cream-200 sticky top-0 z-40">
  <div class="container mx-auto px-4 py-3">
    <div class="flex items-center justify-between">
      <!-- Left: Logo & Mobile Menu -->
      <div class="flex items-center">
        <button onclick="openSidebar()" class="lg:hidden p-2 mr-3 text-gray-600 hover:text-teal-600">
          <i class="fas fa-bars text-xl"></i>
        </button>
        <div class="flex items-center">
          <div class="w-10 h-10 rounded-lg gradient-bg flex items-center justify-center text-white mr-3">
            <i class="fas fa-mountain text-lg"></i>
          </div>
          <div>
            <h1 class="text-xl font-bold gradient-bg from-teal-600 to-teal-800 bg-clip-text text-transparent">SPK Gunung</h1>
            <p class="text-xs text-gray-500">Sistem Penunjang Keputusan Gunung Terbaik Untuk Pemula</p>
          </div>
        </div>
      </div>
      
      <!-- Center: Desktop Menu -->
      <div class="hidden lg:flex items-center space-x-1">
        <a href="dashboard.php" class="flex items-center px-4 py-2 rounded-lg mx-1 <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
          <i class="fas fa-home mr-2"></i>
          <span>Dashboard</span>
        </a>
        <a href="ranking.php" class="flex items-center px-4 py-2 rounded-lg mx-1 <?= basename($_SERVER['PHP_SELF']) == 'ranking.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
          <i class="fas fa-trophy mr-2"></i>
          <span>Peringkat</span>
        </a>
       
        
      </div>
  
      <div class="flex items-center space-x-4">
     
        <div class="relative group">
          <button class="flex items-center space-x-2 px-3 py-2 rounded-lg hover:bg-gray-100">
            <div class="w-8 h-8 rounded-full gradient-bg flex items-center justify-center text-white">
              <?php if(!empty($_SESSION['nama_lengkap'])): ?>
                <span class="text-sm font-medium"><?= strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)) ?></span>
              <?php else: ?>
                <i class="fas fa-user"></i>
              <?php endif; ?>
            </div>
            <div class="text-left hidden md:block">
              <span class="font-medium text-sm"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'User') ?></span>
              <div class="flex items-center text-xs text-gray-500">
              
                <span><?= ucfirst($_SESSION['pengalaman'] ?? 'Pemula') ?></span>
              </div>
            </div>
            <i class="fas fa-chevron-down text-xs text-gray-500"></i>
          </button>
          
          <!-- Dropdown Menu -->
          <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-cream-200 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
            <div class="p-3 border-b border-cream-200">
              <a href="../user/profil.php"><p class="font-medium"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'User') ?></p></a>
              <p class="text-xs text-gray-500 flex items-center">
                <span class="px-2 py-1 bg-teal-100 text-teal-800 rounded-full text-xs mr-2">
                  <?= ucfirst($_SESSION['pengalaman'] ?? 'Pemula') ?>
                </span>
                Pendaki
              </p>
            </div>
     
            <div class="border-t border-cream-200">
              <a href="../auth/logout.php" class="flex items-center p-3 text-red-500 hover:bg-red-50 rounded-b-lg">
                <i class="fas fa-sign-out-alt mr-2"></i>
                <span>Keluar</span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</nav>

<!-- Main Content -->
<main class="container mx-auto px-4 py-6 min-h-[calc(100vh-140px)]">
  <!-- Success/Error Messages -->
  <?php if(isset($_SESSION['success'])): ?>
    <div class="mb-6 p-4 bg-teal-50 border-l-4 border-teal-500 rounded-lg animate-fade-in">
      <div class="flex items-center">
        <i class="fas fa-check-circle text-teal-500 mr-3"></i>
        <p class="text-teal-800"><?= htmlspecialchars($_SESSION['success']) ?></p>
        <button onclick="this.parentElement.parentElement.remove()" class="ml-auto text-teal-600 hover:text-teal-800">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>
  
  <?php if(isset($_SESSION['error'])): ?>
    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-fade-in">
      <div class="flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
        <p class="text-red-800"><?= htmlspecialchars($_SESSION['error']) ?></p>
        <button onclick="this.parentElement.parentElement.remove()" class="ml-auto text-red-600 hover:text-red-800">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>
 
  <!-- Add CSS for animation -->
  <style>
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in {
      animation: fadeIn 0.3s ease-out;
    }
  </style>

  <script>
    // Sidebar functions
    function openSidebar() {
      document.getElementById('mobile-sidebar').style.display = 'flex';
      document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
      document.getElementById('mobile-sidebar').style.display = 'none';
      document.body.style.overflow = 'auto';
    }
    
    // Close sidebar when clicking outside
    document.getElementById('mobile-sidebar')?.addEventListener('click', function(e) {
      if(e.target === this || e.target.classList.contains('bg-black')) {
        closeSidebar();
      }
    });
    
    // Highlight active nav item
    function highlightActiveNav() {
      const currentPage = window.location.pathname.split('/').pop();
      const navLinks = document.querySelectorAll('nav a');
      
      navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href && href.includes(currentPage)) {
          link.classList.add('nav-active');
        } else {
          link.classList.remove('nav-active');
        }
      });
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
      highlightActiveNav();
      
      // Auto-hide messages after 5 seconds
      setTimeout(() => {
        const alerts = document.querySelectorAll('.bg-teal-50, .bg-red-50');
        alerts.forEach(alert => {
          if(alert.querySelector('.fa-times')) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
          }
        });
      }, 5000);
    });
  </script>