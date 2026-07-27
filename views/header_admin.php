<?php
if(session_status() === PHP_SESSION_NONE) session_start();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SPK Gunung - Sistem Pendukung Keputusan</title>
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
            },
            indigo: {
              50: '#eef2ff',
              100: '#e0e7ff',
              200: '#c7d2fe',
              300: '#a5b4fc',
              400: '#818cf8',
              500: '#6366f1',
              600: '#4f46e5',
              700: '#4338ca',
              800: '#3730a3',
              900: '#312e81',
            },
            purple: {
              50: '#faf5ff',
              100: '#f3e8ff',
              200: '#e9d5ff',
              300: '#d8b4fe',
              400: '#c084fc',
              500: '#a855f7',
              600: '#9333ea',
              700: '#7e22ce',
              800: '#6b21a5',
              900: '#581c87',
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
    .sidebar-link:hover {
      border-left-color: #ec4899;
      background: linear-gradient(90deg, #fce7f3 0%, #ffffff 100%);
    }
    .sidebar-link.active {
      border-left-color: #ec4899;
      background: linear-gradient(90deg, #fce7f3 0%, #ffffff 100%);
      color: #db2777;
      font-weight: 600;
    }
    .gradient-bg {
      background: linear-gradient(135deg, #ec4899 0%, #14b8a6 100%);
    }
    .nav-active {
      background: linear-gradient(135deg, #fce7f3 0%, #ccfbf1 100%);
      color: #0f766e;
      font-weight: 600;
    }
    .menu-group-title {
      font-size: 0.7rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #9ca3af;
      margin-bottom: 0.75rem;
      padding-left: 1rem;
    }
    .scrollbar-hide::-webkit-scrollbar {
      display: none;
    }
    .scrollbar-hide {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }
  </style>
</head>
<body class="font-sans">

<!-- Sidebar untuk Mobile -->
<div id="mobile-sidebar" class="fixed inset-0 z-50 flex lg:hidden" style="display: none;">
  <div class="fixed inset-0 bg-black bg-opacity-50" onclick="closeSidebar()"></div>
  <div class="relative w-72 bg-white shadow-xl overflow-y-auto max-h-screen">
    <div class="p-5 border-b border-cream-200 sticky top-0 bg-white z-10">
      <div class="flex items-center justify-between">
        <div class="flex items-center">
          <div class="w-10 h-10 rounded-lg gradient-bg flex items-center justify-center text-white mr-3">
            <i class="fas fa-mountain text-lg"></i>
          </div>
          <div>
            <span class="text-lg font-bold bg-gradient-to-r from-pink-600 to-teal-600 bg-clip-text text-transparent">SPK Gunung</span>
            <p class="text-xs text-gray-500">Sistem Pendukung Keputusan</p>
          </div>
        </div>
        <button onclick="closeSidebar()" class="text-gray-400 hover:text-gray-600">
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>
    </div>
    
    <div class="p-4">
      <?php if(isset($_SESSION['login'])): ?>
        <!-- Dashboard -->
        <a href="dashboard.php" class="sidebar-link flex items-center p-3 mb-1 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
          <i class="fas fa-chart-line w-5 mr-3 text-pink-500"></i>
          <span>Dashboard</span>
        </a>
        
        <!-- Data Master Group -->
        <div class="mt-4 mb-2">
          <div class="menu-group-title">DATA MASTER</div>
          <a href="gunung.php" class="sidebar-link flex items-center p-3 mb-1 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'gunung.php' ? 'active' : '' ?>">
            <i class="fas fa-mountain w-5 mr-3 text-teal-500"></i>
            <span>Data Gunung</span>
          </a>
          <a href="kriteria.php" class="sidebar-link flex items-center p-3 mb-1 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'kriteria.php' ? 'active' : '' ?>">
            <i class="fas fa-list-check w-5 mr-3 text-teal-500"></i>
            <span>Data Kriteria</span>
          </a>
        </div>
        
        <!-- Metode SAW Group -->
        <div class="mt-4 mb-2">
          <div class="menu-group-title">METODE SAW</div>
          <a href="saw.php" class="sidebar-link flex items-center p-3 mb-1 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'saw.php' || basename($_SERVER['PHP_SELF']) == 'saw_detail.php' ? 'active' : '' ?>">
            <i class="fas fa-calculator w-5 mr-3 text-pink-500"></i>
            <span>Simple Additive Weighting</span>
          </a>
        </div>
        
        <!-- Metode AHP Group -->
        <div class="mt-4 mb-2">
          <div class="menu-group-title">METODE AHP</div>
          <a href="ahp.php" class="sidebar-link flex items-center p-3 mb-1 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'ahp.php' || basename($_SERVER['PHP_SELF']) == 'ahp_detail.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar w-5 mr-3 text-indigo-500"></i>
            <span>Analytic Hierarchy Process</span>
          </a>
        </div>
        
        <!-- Rekomendasi Group -->
        <div class="mt-4 mb-2">
          <div class="menu-group-title">REKOMENDASI</div>
          <a href="hasil.php" class="sidebar-link flex items-center p-3 mb-1 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'hasil.php' ? 'active' : '' ?>">
            <i class="fas fa-trophy w-5 mr-3 text-yellow-500"></i>
            <span>Hasil Rekomendasi</span>
          </a>
        </div>
        
        <!-- User Section -->
        <div class="mt-8 pt-4 border-t border-cream-200">
          <div class="flex items-center p-3 mb-2">
            <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white mr-3">
              <i class="fas fa-user"></i>
            </div>
            <div>
              <p class="font-medium text-gray-800"><?= htmlspecialchars($_SESSION['user'] ?? 'Admin') ?></p>
              <p class="text-xs text-gray-500">Administrator</p>
            </div>
          </div>
          <a href="../auth/logout.php" class="flex items-center p-3 text-red-500 hover:bg-red-50 rounded-lg mt-2 transition-all">
            <i class="fas fa-sign-out-alt w-5 mr-3"></i>
            <span>Keluar</span>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Navbar -->
<nav class="bg-white shadow-lg border-b border-cream-200 sticky top-0 z-40">
  <div class="container mx-auto px-4 py-3">
    <div class="flex items-center justify-between">
      <!-- Left Section -->
      <div class="flex items-center">
        <button onclick="openSidebar()" class="lg:hidden p-2 mr-3 text-gray-600 hover:text-pink-600 transition-colors">
          <i class="fas fa-bars text-xl"></i>
        </button>
        <div class="flex items-center">
          <div class="w-10 h-10 rounded-lg gradient-bg flex items-center justify-center text-white mr-3 shadow-sm">
            <i class="fas fa-mountain text-xl"></i>
          </div>
          <div class="hidden sm:block">
            <h1 class="text-xl font-bold bg-gradient-to-r from-pink-600 to-teal-600 bg-clip-text text-transparent">SPK Gunung</h1>
            <p class="text-xs text-gray-500">Sistem Pendukung Keputusan Pemilihan Gunung</p>
          </div>
        </div>
      </div>
      
      <!-- Desktop Navigation -->
      <div class="hidden lg:flex items-center space-x-1">
        <?php if(isset($_SESSION['login'])): ?>
          <a href="dashboard.php" class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-chart-line mr-2"></i>
            <span>Dashboard</span>
          </a>
          <a href="gunung.php" class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'gunung.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-mountain mr-2"></i>
            <span>Gunung</span>
          </a>
          <a href="kriteria.php" class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'kriteria.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-list-check mr-2"></i>
            <span>Kriteria</span>
          </a>
          
          <!-- SAW Dropdown -->
          <div class="relative group">
             <a href="saw.php"><button href="" class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'saw.php' || basename($_SERVER['PHP_SELF']) == 'saw_detail.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
              <i class="fas fa-calculator mr-2 text-pink-500"></i>
             <span>SAW</span>
              
            </button></a>
            
          </div>
          
          <!-- AHP Dropdown -->
          <div class="relative group">
           <a href="ahp.php"> <button class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'ahp.php' || basename($_SERVER['PHP_SELF']) == 'ahp_detail.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
              <i class="fas fa-chart-bar mr-2 text-indigo-500"></i>
              <span>AHP</span>
              
            </button></a>
            
          </div>
          
          <a href="hasil.php" class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'hasil.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-trophy mr-2 text-yellow-500"></i>
            <span>Rekomendasi</span>
          </a>
          
          <!-- User Profile Dropdown -->
          <div class="relative group ml-2">
            <button class="flex items-center space-x-2 px-3 py-2 rounded-lg bg-cream-100 hover:bg-cream-200 transition-all">
              <div class="w-8 h-8 rounded-full gradient-bg flex items-center justify-center text-white">
                <i class="fas fa-user text-sm"></i>
              </div>
              <span class="font-medium text-gray-700"><?= htmlspecialchars($_SESSION['user'] ?? 'Admin') ?></span>
              <i class="fas fa-chevron-down text-xs text-gray-500"></i>
            </button>
            <div class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-cream-200 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
              <div class="p-4 border-b border-cream-200 bg-gradient-to-r from-pink-50 to-teal-50 rounded-t-xl">
                <div class="flex items-center">
                  <div class="w-10 h-10 rounded-full gradient-bg flex items-center justify-center text-white mr-3">
                    <i class="fas fa-user"></i>
                  </div>
                  <div>
                    <p class="font-bold text-gray-800"><?= htmlspecialchars($_SESSION['user'] ?? 'Admin') ?></p>
                    <p class="text-xs text-gray-500">Administrator</p>
                  </div>
                </div>
              </div>
              <div class="p-2">
              
                <div class="border-t border-cream-200 my-1"></div>
                <a href="../auth/logout.php" class="flex items-center p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                  <i class="fas fa-sign-out-alt w-5 mr-3"></i>
                  <span>Keluar</span>
                </a>
              </div>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="flex items-center px-4 py-2 rounded-lg mx-1 transition-all <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'nav-active' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-sign-in-alt mr-2"></i>
            <span>Login</span>
          </a>
        <?php endif; ?>
      </div>
      
      <!-- Mobile Menu Button -->
      <div class="flex lg:hidden items-center">
        <?php if(isset($_SESSION['login'])): ?>
          <div class="relative">
            <button onclick="toggleMobileProfile()" class="w-8 h-8 rounded-full gradient-bg flex items-center justify-center text-white">
              <i class="fas fa-user text-sm"></i>
            </button>
            <div id="mobileProfileMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-cream-200 hidden z-50">
              <div class="p-3 border-b border-cream-200">
                <p class="font-medium"><?= htmlspecialchars($_SESSION['user'] ?? 'Admin') ?></p>
                <p class="text-xs text-gray-500">Administrator</p>
              </div>
              <a href="../auth/logout.php" class="flex items-center p-3 text-red-500 hover:bg-red-50 rounded-b-lg">
                <i class="fas fa-sign-out-alt mr-2"></i>
                <span>Keluar</span>
              </a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- Main Content -->
<main class="container mx-auto px-4 py-6">
  <?php if(isset($_SESSION['success'])): ?>
    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg shadow-sm">
      <div class="flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3"></i>
        <p class="text-green-800"><?= htmlspecialchars($_SESSION['success']) ?></p>
        <button onclick="this.parentElement.parentElement.remove()" class="ml-auto text-green-600 hover:text-green-800">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>
  
  <?php if(isset($_SESSION['error'])): ?>
    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg shadow-sm">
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
  
  function toggleMobileProfile() {
    const menu = document.getElementById('mobileProfileMenu');
    if(menu) {
      menu.classList.toggle('hidden');
    }
  }
  
  // Close mobile profile menu when clicking outside
  document.addEventListener('click', function(event) {
    const profileBtn = document.querySelector('.lg\\:hidden .relative button');
    const profileMenu = document.getElementById('mobileProfileMenu');
    if(profileMenu && !profileMenu.classList.contains('hidden')) {
      if(!event.target.closest('.lg\\:hidden .relative')) {
        profileMenu.classList.add('hidden');
      }
    }
  });
  
  // Auto-hide success/error messages after 5 seconds
  setTimeout(() => {
    const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50');
    alerts.forEach(alert => {
      alert.style.transition = 'opacity 0.5s';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    });
  }, 5000);
  
  // Highlight active nav item based on current page
  function highlightActiveNav() {
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('nav a, .sidebar-link');
    
    navLinks.forEach(link => {
      const href = link.getAttribute('href');
      if(href && href === currentPage) {
        link.classList.add('active');
      } else if(href && currentPage.includes('saw') && href === 'saw.php') {
        link.classList.add('active');
      } else if(href && currentPage.includes('ahp') && href === 'ahp.php') {
        link.classList.add('active');
      } else if(href && currentPage.includes('detail') && href === 'saw.php') {
        // Untuk halaman detail, jangan highlight
      } else if(href && currentPage.includes('detail') && href === 'ahp.php') {
        // Untuk halaman detail, jangan highlight
      }
    });
  }
  
  // Initialize on page load
  document.addEventListener('DOMContentLoaded', function() {
    highlightActiveNav();
  });
</script>