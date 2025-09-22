</main>
        <!-- Main Content End -->

        <!-- Bottom Navigation -->
        <footer class="fixed bottom-0 left-0 right-0 max-w-lg mx-auto bg-[#161b22] border-t border-gray-700 z-50 bottom-nav">
            <nav class="flex justify-around items-center p-3">
                <a href="index.php" class="text-center text-gray-400 hover:text-white">
                    <i class="fas fa-home fa-lg"></i>
                    <span class="block text-xs">Home</span>
                </a>
                <a href="my_tournaments.php" class="text-center text-gray-400 hover:text-white">
                    <i class="fas fa-trophy fa-lg"></i>
                    <span class="block text-xs">My Tournaments</span>
                </a>
                <a href="wallet.php" class="text-center text-gray-400 hover:text-white">
                    <i class="fas fa-wallet fa-lg"></i>
                    <span class="block text-xs">Wallet</span>
                </a>
                <a href="profile.php" class="text-center text-gray-400 hover:text-white">
                    <i class="fas fa-user fa-lg"></i>
                    <span class="block text-xs">Profile</span>
                </a>
            </nav>
        </footer>

    </div> <!-- .container -->

    <script>
        // Disable Right Click
        document.addEventListener('contextmenu', event => event.preventDefault());

        // Disable Zoom
        document.addEventListener('keydown', function (event) {
            if (event.ctrlKey === true && (event.key === '+' || event.key === '-')) {
                event.preventDefault();
            }
        });
        document.addEventListener('wheel', function(event) {
            if (event.ctrlKey) {
                event.preventDefault();
            }
        }, { passive: false });

        // Set active class on bottom nav based on current page
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.bottom-nav a');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>
