<script>
(function(){function setActive(){var h=location.hash;var links=document.querySelectorAll('.dash-side nav a');if(!h)return;links.forEach(function(a){a.classList.toggle('active',a.getAttribute('href')&&a.getAttribute('href').endsWith(h));});}
window.addEventListener('hashchange',setActive);setActive();})();
</script>
  </main>
</div>
<?php include __DIR__ . '/chatbot-widget.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/chatbot.js?v=24"></script>
<script src="assets/js/micro.js?v=24" defer></script>
</body>
</html>
