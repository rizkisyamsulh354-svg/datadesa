// app.js - Public Interactions and Chart.js Visualizations for SIDATRA Desa Way Ilahan

document.addEventListener("DOMContentLoaded", () => {
    // --- 1. Navigation & Section Toggling ---
    window.switchSection = (sectionName) => {
        // Remove active class from all sections
        const sections = document.querySelectorAll(".app-section");
        sections.forEach(sec => sec.classList.remove("active"));

        // Add active class to target section
        const targetSection = document.getElementById(`${sectionName}-section`);
        if (targetSection) {
            targetSection.classList.add("active");
        }

        // Update active class on nav links
        const navLinks = document.querySelectorAll(".nav-link");
        navLinks.forEach(link => {
            link.classList.remove("active");
            if (link.getAttribute("onclick") && link.getAttribute("onclick").includes(sectionName)) {
                link.classList.add("active");
            }
        });

        // Trigger animations/charts rendering on section change
        if (sectionName === 'finances') {
            animateProgressBars();
        }

        // Close mobile menu if open
        const navLinksContainer = document.getElementById("navLinks");
        if (navLinksContainer) {
            navLinksContainer.classList.remove("active");
        }

        // Scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });

        // Save current tab in hash
        window.location.hash = sectionName;
    };

    // Check hash on page load
    const currentHash = window.location.hash.substring(1);
    if (currentHash && ['home', 'profile', 'apparatus', 'demographics', 'finances', 'news', 'gallery-docs', 'contact'].includes(currentHash)) {
        switchSection(currentHash);
    }

    // --- 2. Mobile Menu Toggle ---
    const menuToggle = document.getElementById("menuToggle");
    const navLinks = document.getElementById("navLinks");
    if (menuToggle && navLinks) {
        menuToggle.addEventListener("click", () => {
            navLinks.classList.toggle("active");
        });
    }

    // --- 3. Finance (APBDes) Sub-tab Switching ---
    window.switchFinanceTab = (tabName) => {
        // Toggle tab buttons
        const tabBtns = document.querySelectorAll("#finances-section .tab-btn");
        tabBtns.forEach(btn => {
            btn.classList.remove("active");
            if (btn.getAttribute("onclick").includes(tabName)) {
                btn.classList.add("active");
            }
        });

        // Toggle financial panes
        const panes = document.querySelectorAll(".finance-pane");
        panes.forEach(pane => {
            pane.style.display = "none";
            pane.classList.remove("active");
        });

        const activePane = document.getElementById(`fin-${tabName}-pane`);
        if (activePane) {
            activePane.style.display = "block";
            activePane.classList.add("active");
            animateProgressBars();
        }
    };

    // Animate APBDes realization progress bars
    function animateProgressBars() {
        const activePane = document.querySelector(".finance-pane.active");
        if (!activePane) return;

        const progressFills = activePane.querySelectorAll(".progress-bar-fill");
        progressFills.forEach(fill => {
            const targetWidth = fill.getAttribute("data-width") || "0%";
            setTimeout(() => {
                fill.style.width = targetWidth;
            }, 100);
        });
    }

    // --- 4. News Filters ---
    window.filterNews = (category) => {
        // Toggle news filter buttons active state
        const filterBtns = document.querySelectorAll("#news-section .news-filter .tab-btn");
        filterBtns.forEach(btn => {
            btn.classList.remove("active");
            if (btn.getAttribute("onclick").includes(category)) {
                btn.classList.add("active");
            }
        });

        // Filter news items
        const newsItems = document.querySelectorAll(".news-item-box");
        newsItems.forEach(item => {
            const type = item.getAttribute("data-type");
            if (category === 'All' || type === category) {
                item.style.display = "flex";
            } else {
                item.style.display = "none";
            }
        });
    };

    // --- 5. News Modal & Lightbox Controls ---
    const newsModal = document.getElementById("newsModal");
    const closeNewsModal = document.getElementById("closeNewsModal");

    window.openNewsModal = (title, content, imagePath, dateStr, typeStr) => {
        document.getElementById("modalTitle").innerText = title;
        document.getElementById("modalMeta").innerHTML = `<i class="fa-regular fa-calendar-days"></i> ${dateStr} &nbsp;|&nbsp; <span class="badge ${typeStr === 'Pengumuman' ? 'badge-warning' : 'badge-success'}">${typeStr}</span>`;

        const imgWrap = document.getElementById("modalImageWrap");
        const imgEl = document.getElementById("modalImage");
        if (imagePath && imagePath.trim() !== '') {
            imgEl.src = imagePath;
            imgWrap.style.display = "block";
        } else {
            imgEl.src = "";
            imgWrap.style.display = "none";
        }

        document.getElementById("modalContent").innerText = content;
        newsModal.classList.add("active");
    };

    if (closeNewsModal && newsModal) {
        closeNewsModal.addEventListener("click", () => {
            newsModal.classList.remove("active");
        });
        newsModal.addEventListener("click", (e) => {
            if (e.target === newsModal) {
                newsModal.classList.remove("active");
            }
        });
    }

    // Gallery Lightbox
    const galleryLightbox = document.getElementById("galleryLightbox");
    const closeLightbox = document.getElementById("closeLightbox");
    const lightboxImage = document.getElementById("lightboxImage");
    const lightboxCaption = document.getElementById("lightboxCaption");

    window.openGalleryLightbox = (imagePath, title) => {
        lightboxImage.src = imagePath;
        lightboxCaption.innerText = title;
        galleryLightbox.classList.add("active");
    };

    if (closeLightbox && galleryLightbox) {
        closeLightbox.addEventListener("click", () => {
            galleryLightbox.classList.remove("active");
        });
        galleryLightbox.addEventListener("click", (e) => {
            if (e.target === galleryLightbox) {
                galleryLightbox.classList.remove("active");
            }
        });
    }

    // --- 6. Demographic Charts Rendering (Chart.js) ---
    const demoDataEl = document.getElementById("demographic-data");
    if (demoDataEl) {
        try {
            const genderRaw = JSON.parse(demoDataEl.getAttribute("data-gender") || "[]");
            const occupationRaw = JSON.parse(demoDataEl.getAttribute("data-occupation") || "[]");
            const educationRaw = JSON.parse(demoDataEl.getAttribute("data-education") || "[]");
            const dusunRaw = JSON.parse(demoDataEl.getAttribute("data-dusun") || "[]");

            // Chart color settings
            const emeraldColor = "#1a4b3b";
            const emeraldLightColor = "#3e7562";
            const goldColor = "#f59e0b";
            const goldLightColor = "#fcd34d";
            const blueColor = "#3b82f6";
            const purpleColor = "#8b5cf6";
            const grayColor = "#6b7280";

            // A. Gender Pie Chart
            const genderCtx = document.getElementById("genderChart");
            if (genderCtx) {
                new Chart(genderCtx, {
                    type: 'doughnut',
                    data: {
                        labels: genderRaw.map(d => d.label),
                        datasets: [{
                            data: genderRaw.map(d => d.count),
                            backgroundColor: [emeraldLightColor, goldColor],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { font: { family: 'Outfit', size: 12 } }
                            }
                        },
                        cutout: '60%'
                    }
                });
            }

            // B. Dusun Bar Chart
            const dusunCtx = document.getElementById("dusunChart");
            if (dusunCtx) {
                new Chart(dusunCtx, {
                    type: 'bar',
                    data: {
                        labels: dusunRaw.map(d => d.label),
                        datasets: [{
                            label: 'Jumlah Penduduk',
                            data: dusunRaw.map(d => d.count),
                            backgroundColor: emeraldColor,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { font: { family: 'Inter' } }
                            },
                            x: {
                                ticks: { font: { family: 'Outfit', weight: 'bold' } }
                            }
                        }
                    }
                });
            }

            // C. Occupation Chart (Horizontal Bar)
            const occupationCtx = document.getElementById("occupationChart");
            if (occupationCtx) {
                new Chart(occupationCtx, {
                    type: 'bar',
                    data: {
                        labels: occupationRaw.map(d => d.label),
                        datasets: [{
                            label: 'Pekerjaan Utama',
                            data: occupationRaw.map(d => d.count),
                            backgroundColor: goldColor,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { font: { family: 'Inter' } }
                            },
                            y: {
                                ticks: { font: { family: 'Outfit', weight: 'bold' } }
                            }
                        }
                    }
                });
            }

            // D. Education Chart
            const educationCtx = document.getElementById("educationChart");
            if (educationCtx) {
                new Chart(educationCtx, {
                    type: 'bar',
                    data: {
                        labels: educationRaw.map(d => d.label),
                        datasets: [{
                            label: 'Tingkat Pendidikan Terakhir',
                            data: educationRaw.map(d => d.count),
                            backgroundColor: [emeraldColor, emeraldLightColor, goldColor, blueColor, purpleColor],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { font: { family: 'Inter' } }
                            },
                            x: {
                                ticks: { font: { family: 'Outfit', weight: 'bold' } }
                            }
                        }
                    }
                });
            }

        } catch (error) {
            console.error("Gagal memuat chart demografi:", error);
        }
    }
});
