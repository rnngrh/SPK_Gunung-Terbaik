</main>

<footer class="bg-white border-t border-cream-200 mt-12">
  <div class="container mx-auto px-4 py-6">
    <div class="flex flex-col md:flex-row justify-between items-center">
      <div class="mb-4 md:mb-0">
        <div class="flex items-center">
          <div class="w-8 h-8 rounded-lg gradient-bg flex items-center justify-center text-white mr-3">
            <i class="fas fa-mountain"></i>
          </div>
          <span class="font-bold text-lg bg-gradient-to-r from-pink-600 to-teal-600 bg-clip-text text-transparent">SPK Gunung</span>
        </div>
        <p class="text-gray-600 text-sm mt-2">Sistem Pendukung Keputusan Pemilihan Gunung terbaik untuk Pemula</p>
      </div>
      
    </div>
    
    <div class="text-center mt-6 pt-4 border-t border-cream-200 text-gray-500 text-sm">
      <p>© <?= date('Y') ?> SPK Gunung - Menggunakan Metode SAW & AHP</p>
    </div>
  </div>
</footer>

<script>
  // Sidebar functions
  function openSidebar() {
    document.getElementById('mobile-sidebar').style.display = 'flex';
  }
  
  function closeSidebar() {
    document.getElementById('mobile-sidebar').style.display = 'none';
  }
  
  // Auto-hide success/error messages after 5 seconds
  setTimeout(() => {
    const alerts = document.querySelectorAll('[class*="bg-"] .fa-times');
    alerts.forEach(btn => {
      if(btn.closest('[class*="bg-"]')) {
        btn.closest('[class*="bg-"]').remove();
      }
    });
  }, 5000);
  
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
  });
</script>
</body>
</html>