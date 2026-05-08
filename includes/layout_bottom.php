    </main>
</div>

<!-- Progressive Loader (Premium Touch) -->
<div id="pageLoader" class="fixed top-0 left-0 w-full h-1 z-[9999] pointer-events-none">
    <div class="h-full bg-brand-600 transition-all duration-300 w-0 shadow-[0_0_10px_#2563eb]"></div>
</div>

<script>
    // Initialize Lucide Icons
    lucide.createIcons();

    // Sidebar Toggle Logic
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggleSidebar');
    const sidebarTexts = document.querySelectorAll('.sidebar-text');
    let isCollapsed = false;

    toggleBtn.addEventListener('click', () => {
        isCollapsed = !isCollapsed;
        if (isCollapsed) {
            sidebar.classList.remove('sidebar-expanded');
            sidebar.classList.add('sidebar-collapsed');
            sidebarTexts.forEach(text => text.classList.add('hidden'));
        } else {
            sidebar.classList.remove('sidebar-collapsed');
            sidebar.classList.add('sidebar-expanded');
            sidebarTexts.forEach(text => text.classList.remove('hidden'));
        }
    });

    // --- Smart Navigation (No-Reload) ---
    const pageLoader = document.getElementById('pageLoader').firstElementChild;
    const mainContent = document.querySelector('main');
    const pageTitleHeader = document.getElementById('pageTitle');

    function executeScripts(container) {
        const scripts = container.querySelectorAll('script');
        scripts.forEach(oldScript => {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
            newScript.appendChild(document.createTextNode(oldScript.innerHTML));
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });
    }

    async function loadPage(url, push = true) {
        // Start loader
        pageLoader.style.width = '30%';
        pageLoader.style.opacity = '1';

        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error('Network response was not ok');
            
            pageLoader.style.width = '70%';
            const html = await response.text();
            
            // Create a temporary parser
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContent = doc.querySelector('main');
            const newTitle = doc.title;
            const newHeaderTitle = doc.getElementById('pageTitle')?.innerText || 'Dashboard';

            if (newContent) {
                // Update main content
                mainContent.innerHTML = newContent.innerHTML;
                document.title = newTitle;
                if (pageTitleHeader) pageTitleHeader.innerText = newHeaderTitle;

                // Update URL
                if (push) history.pushState({ url }, '', url);

                // Update Active State in Sidebar
                const filename = url.split('/').pop() || 'index.php';
                document.querySelectorAll('#sidebar a').forEach(link => {
                    const linkFile = link.getAttribute('href').split('/').pop();
                    if (linkFile === filename) {
                        link.classList.add('bg-blue-50', 'text-brand-600', 'font-bold');
                        link.classList.remove('text-gray-500', 'hover:bg-gray-50', 'hover:text-gray-800');
                    } else {
                        link.classList.remove('bg-blue-50', 'text-brand-600', 'font-bold');
                        link.classList.add('text-gray-500', 'hover:bg-gray-50', 'hover:text-gray-800');
                    }
                });

                // Re-initialize Lucide
                lucide.createIcons();
                // Execute any script inside the main content
                executeScripts(mainContent);
                
                // Scroll to top
                mainContent.scrollTop = 0;
            }

            pageLoader.style.width = '100%';
            setTimeout(() => { 
                pageLoader.style.opacity = '0';
                setTimeout(() => { pageLoader.style.width = '0'; }, 300);
            }, 300);

        } catch (error) {
            console.error('Fetch error:', error);
            window.location.href = url; // Fallback to normal load
        }
    }

    // Intercept Clicks
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;

        const url = link.getAttribute('href');
        const isInternal = url && !url.startsWith('http') && !url.startsWith('#') && !url.includes('logout.php') && !url.includes('switch_role.php') && !url.includes('download_template.php') && !url.includes('export_csv.php');

        if (isInternal) {
            e.preventDefault();
            loadPage(url);
        }
    });

    // Handle Back/Forward
    window.addEventListener('popstate', (e) => {
        if (e.state && e.state.url) {
            loadPage(e.state.url, false);
        }
    });

    // Custom Scrollbar Style
    const scrollStyle = document.createElement('style');
    scrollStyle.innerHTML = `
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #d1d5db; }
    `;
    document.head.appendChild(scrollStyle);
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
