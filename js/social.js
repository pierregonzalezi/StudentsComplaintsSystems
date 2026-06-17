// Live Search Functionality
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('live-search-input');
    const searchDropdown = document.getElementById('search-results-dropdown');
    const searchContainer = document.getElementById('search-results-container');
    const searchLoading = document.getElementById('search-loading');

    if (!searchInput || !searchDropdown) return;

    let debounceTimeout;

    searchInput.addEventListener('input', (e) => {
        const query = e.target.value.trim();

        clearTimeout(debounceTimeout);

        if (query.length < 2) {
            searchDropdown.classList.add('hidden');
            searchLoading.classList.add('hidden');
            return;
        }

        searchLoading.classList.remove('hidden');

        debounceTimeout = setTimeout(async () => {
            try {
                const response = await fetch(`/complaintSystem/actions/search.php?q=${encodeURIComponent(query)}`);
                const results = await response.json();

                searchContainer.innerHTML = '';

                if (results.length > 0) {
                    results.forEach(item => {
                        const div = document.createElement('a');
                        div.href = `/complaintSystem/complaint_detail.php?id=${item.id}`;
                        div.className = 'block p-4 hover:bg-slate-50 transition-colors group';
                        div.innerHTML = `
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-black text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded uppercase tracking-wider">#${item.category}</span>
                                <span class="text-[10px] text-slate-400 font-bold truncate max-w-[100px]">${item.full_name}</span>
                            </div>
                            <p class="text-sm font-medium text-slate-800 group-hover:text-indigo-600 transition-colors">${item.preview}</p>
                        `;
                        searchContainer.appendChild(div);
                    });
                } else {
                    searchContainer.innerHTML = `
                        <div class="p-6 text-center text-slate-400">
                            <i class="fa-solid fa-magnifying-glass mb-2 text-xl"></i>
                            <p class="text-sm">No results found for "${query}"</p>
                        </div>
                    `;
                }

                searchDropdown.classList.remove('hidden');
            } catch (error) {
                console.error("Search error:", error);
            } finally {
                searchLoading.classList.add('hidden');
            }
        }, 300); // 300ms debounce
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
            searchDropdown.classList.add('hidden');
        }
    });

    // Show dropdown when focusing on input if there's a query
    searchInput.addEventListener('focus', () => {
        if (searchInput.value.trim().length >= 2 && searchContainer.innerHTML.trim() !== '') {
            searchDropdown.classList.remove('hidden');
        }
    });
});
