// Theme Toggle Functionality
function toggleTheme() {
    const html = document.documentElement;
    const themeIcon = document.getElementById('theme-icon');
    const currentTheme = html.getAttribute('data-theme');

    if (currentTheme === 'dark') {
        html.setAttribute('data-theme', 'light');
        if (themeIcon) themeIcon.className = 'fas fa-moon';
        localStorage.setItem('theme', 'light');
    } else {
        html.setAttribute('data-theme', 'dark');
        if (themeIcon) themeIcon.className = 'fas fa-sun';
        localStorage.setItem('theme', 'dark');
    }
}

// Load saved theme on page load
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    const html = document.documentElement;
    const themeIcon = document.getElementById('theme-icon');

    html.setAttribute('data-theme', savedTheme);
    if (themeIcon) {
        if (savedTheme === 'dark') {
            themeIcon.className = 'fas fa-sun';
        } else {
            themeIcon.className = 'fas fa-moon';
        }
    }
});

// Chart Functions for Dashboard
function createPengaduanChart(monthlyData) {
    const ctx = document.getElementById('pengaduanChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: monthlyData.labels,
            datasets: [{
                label: 'Jumlah Pengaduan',
                data: monthlyData.data,
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

function createKategoriChart(kategoriData) {
    const ctx = document.getElementById('kategoriChart');
    if (!ctx) return;
    
    const colors = [
        '#22c55e', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6',
        '#06b6d4', '#f97316', '#84cc16'
    ];
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: kategoriData.labels,
            datasets: [{
                data: kategoriData.data,
                backgroundColor: colors,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function createStatusChart(statusData) {
    const ctx = document.getElementById('statusChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: statusData.labels,
            datasets: [{
                label: 'Jumlah',
                data: statusData.data,
                backgroundColor: [
                    '#fbbf24', // menunggu
                    '#60a5fa', // diproses  
                    '#22c55e', // selesai
                    '#ef4444'  // ditolak
                ],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

// File Upload Preview
function previewFile(input) {
    const file = input.files[0];
    const preview = document.getElementById('file-preview');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (file.type.startsWith('image/')) {
                preview.innerHTML = `
                    <div class="mt-3">
                        <img src="${e.target.result}" class="img-thumbnail" style="max-height: 200px;">
                        <p class="small text-muted mt-2">${file.name} (${formatFileSize(file.size)})</p>
                    </div>
                `;
            } else {
                preview.innerHTML = `
                    <div class="mt-3 p-3 border rounded">
                        <i class="fas fa-file-alt fa-2x text-primary"></i>
                        <p class="mb-0">${file.name}</p>
                        <small class="text-muted">${formatFileSize(file.size)}</small>
                    </div>
                `;
            }
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '';
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Progress Bar Animation
function animateProgressBar(element, targetPercent) {
    let currentPercent = 0;
    const increment = targetPercent / 50;
    
    const timer = setInterval(() => {
        currentPercent += increment;
        if (currentPercent >= targetPercent) {
            currentPercent = targetPercent;
            clearInterval(timer);
        }
        element.style.width = currentPercent + '%';
        element.setAttribute('aria-valuenow', Math.floor(currentPercent));
    }, 20);
}

// Status Update Modal
function updateStatus(pengaduanId) {
    // This would typically open a modal for status update
    const modal = new bootstrap.Modal(document.getElementById('statusModal'));
    document.getElementById('pengaduan_id').value = pengaduanId;
    modal.show();
}

// Search and Filter Functions
function filterTable() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const kategoriFilter = document.getElementById('kategoriFilter');
    const table = document.getElementById('pengaduanTable');
    
    if (!table) return;
    
    const rows = table.getElementsByTagName('tr');
    const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
    const statusValue = statusFilter ? statusFilter.value : '';
    const kategoriValue = kategoriFilter ? kategoriFilter.value : '';
    
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let showRow = true;
        
        // Search filter
        if (searchTerm && showRow) {
            const rowText = row.textContent.toLowerCase();
            showRow = rowText.includes(searchTerm);
        }
        
        // Status filter  
        if (statusValue && showRow) {
            const statusCell = cells[6]; // Assuming status is in 7th column
            if (statusCell) {
                const statusBadge = statusCell.querySelector('.badge');
                showRow = statusBadge && statusBadge.textContent.toLowerCase().includes(statusValue.toLowerCase());
            }
        }
        
        // Category filter
        if (kategoriValue && showRow) {
            const kategoriCell = cells[3]; // Assuming category is in 4th column
            showRow = kategoriCell && kategoriCell.textContent.includes(kategoriValue);
        }
        
        row.style.display = showRow ? '' : 'none';
    }
}

// Print Function
function printPage() {
    window.print();
}

// Export Functions
function exportToExcel() {
    // Basic implementation - in real scenario you'd use a library like SheetJS
    const table = document.getElementById('pengaduanTable');
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = [];
        const cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length - 1; j++) { // Exclude action column
            row.push(cols[j].innerText);
        }
        csv.push(row.join(','));
    }
    
    downloadCSV(csv.join('\n'), 'pengaduan_data.csv');
}

function downloadCSV(csv, filename) {
    const csvFile = new Blob([csv], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// WhatsApp Integration
function sendWhatsApp(phoneNumber, message) {
    const url = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;
    window.open(url, '_blank');
}

// Notification System
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

// Auto-refresh data (for dashboard)
function autoRefresh() {
    if (window.location.pathname.includes('dashboard.php')) {
        setInterval(() => {
            // Refresh stats without full page reload
            fetch('admin/get_stats.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('total-pengaduan').textContent = data.total;
                    document.getElementById('menunggu-count').textContent = data.menunggu;
                    document.getElementById('diproses-count').textContent = data.diproses;
                    document.getElementById('selesai-count').textContent = data.selesai;
                })
                .catch(error => console.error('Error refreshing stats:', error));
        }, 30000); // Refresh every 30 seconds
    }
}

// Initialize functions when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh for dashboard
    autoRefresh();
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers  
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Add loading states to forms
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="loading me-2"></span>Memproses...';
            }
        });
    });
    
    // Animate progress bars when they come into view
    const progressBars = document.querySelectorAll('.progress-bar');
    const progressObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const progressBar = entry.target;
                const targetPercent = progressBar.getAttribute('aria-valuenow');
                animateProgressBar(progressBar, targetPercent);
                progressObserver.unobserve(progressBar);
            }
        });
    });
    
    progressBars.forEach(bar => {
        progressObserver.observe(bar);
    });
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Back to top button
const backToTopBtn = document.createElement('button');
backToTopBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
backToTopBtn.className = 'btn btn-primary position-fixed';
backToTopBtn.style.cssText = 'bottom: 20px; right: 20px; z-index: 999; border-radius: 50%; width: 50px; height: 50px; display: none;';
backToTopBtn.onclick = () => window.scrollTo({ top: 0, behavior: 'smooth' });

document.body.appendChild(backToTopBtn);

window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        backToTopBtn.style.display = 'block';
    } else {
        backToTopBtn.style.display = 'none';
    }
});