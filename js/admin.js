// admin.js - Administrative Dashboard Client-Side Logic for SIDATRA v2.0

document.addEventListener("DOMContentLoaded", () => {

    // ============================================================
    // 1. Admin Sidebar Tab Switching
    // ============================================================
    window.switchAdminTab = (tabName) => {
        window.location.href = `admin.php?tab=${tabName}`;
    };


    // ============================================================
    // 2. Helper: Generic Modal Open/Close Setup
    // ============================================================
    function setupModal(overlayId, closeId) {
        const overlay = document.getElementById(overlayId);
        const closeBtn = document.getElementById(closeId);
        if (overlay && closeBtn) {
            closeBtn.addEventListener("click", () => overlay.classList.remove("active"));
            overlay.addEventListener("click", (e) => {
                if (e.target === overlay) overlay.classList.remove("active");
            });
        }
        return overlay;
    }

    // ============================================================
    // 3. Apparatus Edit Modal
    // ============================================================
    const editAppModal = setupModal("editApparatusModal", "closeEditAppModal");

    window.openEditApparatusModal = (id, name, role, order) => {
        document.getElementById("edit_app_id").value = id;
        document.getElementById("edit_app_name").value = name;
        document.getElementById("edit_app_role").value = role;
        document.getElementById("edit_app_order").value = order;
        if (editAppModal) editAppModal.classList.add("active");
    };

    // ============================================================
    // 4. Finance Edit Modal
    // ============================================================
    const editFinModal = setupModal("editFinanceModal", "closeEditFinModal");

    window.openEditFinanceModal = (id, type, category, budget, realization, year) => {
        document.getElementById("edit_fin_id").value = id;
        document.getElementById("edit_fin_type").value = type;
        document.getElementById("edit_fin_category").value = category;
        document.getElementById("edit_fin_budget").value = budget;
        document.getElementById("edit_fin_realization").value = realization;
        document.getElementById("edit_fin_year").value = year;
        if (editFinModal) editFinModal.classList.add("active");
    };

    // ============================================================
    // 5. News Edit Modal
    // ============================================================
    const editNewsModal = setupModal("editNewsModal", "closeEditNewsModal");

    window.openEditNewsModal = (id, title, type, content, imgSrc) => {
        document.getElementById("edit_news_id").value = id;
        document.getElementById("edit_news_title").value = title;
        document.getElementById("edit_news_type").value = type;
        document.getElementById("edit_news_content").value = content;

        // Show current image if exists
        const currentImgWrap = document.getElementById("editNewsCurrentImg");
        const currentImgEl = document.getElementById("editNewsCurrentImgEl");
        if (imgSrc && currentImgWrap && currentImgEl) {
            currentImgEl.src = imgSrc;
            currentImgWrap.style.display = "block";
        } else if (currentImgWrap) {
            currentImgWrap.style.display = "none";
        }

        if (editNewsModal) editNewsModal.classList.add("active");
    };

    // ============================================================
    // 6. Gallery Edit Modal
    // ============================================================
    const editGalleryModal = setupModal("editGalleryModal", "closeEditGalleryModal");

    window.openEditGalleryModal = (id, title) => {
        document.getElementById("edit_gal_id").value = id;
        document.getElementById("edit_gal_title").value = title;
        if (editGalleryModal) editGalleryModal.classList.add("active");
    };

    // ============================================================
    // 7. Document Edit Modal
    // ============================================================
    const editDocumentModal = setupModal("editDocumentModal", "closeEditDocumentModal");

    window.openEditDocumentModal = (id, title, description, category) => {
        document.getElementById("edit_doc_id").value = id;
        document.getElementById("edit_doc_title").value = title;
        document.getElementById("edit_doc_desc").value = description;
        document.getElementById("edit_doc_category").value = category;
        if (editDocumentModal) editDocumentModal.classList.add("active");
    };

    // ============================================================
    // 8. Image Lightbox
    // ============================================================
    const lightboxModal = document.getElementById("imageLightboxModal");
    if (lightboxModal) {
        lightboxModal.addEventListener("click", (e) => {
            if (e.target === lightboxModal) lightboxModal.classList.remove("active");
        });
    }

    window.openImageLightbox = (src, caption = "") => {
        const img = document.getElementById("lightboxImg");
        const cap = document.getElementById("lightboxCaption");
        if (img) img.src = src;
        if (cap) cap.textContent = caption;
        if (lightboxModal) lightboxModal.classList.add("active");
    };

    // ============================================================
    // 9. Image Upload Preview (for add forms)
    // ============================================================
    window.previewUploadImage = (input, dropZoneId, nameSpanId) => {
        const dropZone = document.getElementById(dropZoneId);
        const nameSpan = document.getElementById(nameSpanId);
        const previewId = dropZoneId.replace("Drop", "Preview");
        const previewImgId = dropZoneId.replace("Drop", "PreviewImg");
        const preview = document.getElementById(previewId);
        const previewImg = document.getElementById(previewImgId);

        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = (e) => {
                if (previewImg) previewImg.src = e.target.result;
                if (preview) preview.style.display = "block";
                if (dropZone) dropZone.style.display = "none";
                if (nameSpan) nameSpan.textContent = file.name;
            };
            reader.readAsDataURL(file);
        }
    };

    window.clearImagePreview = (inputId, previewId, dropZoneId) => {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        const dropZone = document.getElementById(dropZoneId);
        if (input) input.value = "";
        if (preview) preview.style.display = "none";
        if (dropZone) dropZone.style.display = "flex";
    };

    // ============================================================
    // 10. Document File Preview
    // ============================================================
    window.previewDocFile = (input, dropZoneId, nameSpanId) => {
        const dropZone = document.getElementById(dropZoneId);
        const nameSpan = document.getElementById(nameSpanId);

        if (input.files && input.files[0]) {
            const file = input.files[0];
            const ext = file.name.split(".").pop().toUpperCase();
            const iconMap = {
                PDF: "🔴 PDF",
                DOC: "🔵 Word",
                DOCX: "🔵 Word",
                XLS: "🟢 Excel",
                XLSX: "🟢 Excel",
                ZIP: "🟡 ZIP"
            };
            const label = iconMap[ext] || ext;

            if (dropZone) {
                dropZone.style.borderColor = "var(--success)";
                dropZone.style.background = "rgba(16, 185, 129, 0.05)";
                const icon = dropZone.querySelector("i");
                if (icon) {
                    icon.className = "fa-solid fa-file-circle-check";
                    icon.style.color = "var(--success)";
                }
                const p = dropZone.querySelector("p");
                if (p) p.textContent = `${label}: ${file.name}`;
            }
            if (nameSpan) {
                nameSpan.textContent = `Ukuran: ${(file.size / 1024).toFixed(1)} KB`;
            }
        }
    };

    // ============================================================
    // 11. Drag & Drop support for upload zones
    // ============================================================
    ["newsImageDrop", "galImageDrop", "docFileDrop"].forEach(zoneId => {
        const zone = document.getElementById(zoneId);
        if (!zone) return;

        zone.addEventListener("dragover", (e) => {
            e.preventDefault();
            zone.style.borderColor = "var(--primary-light)";
            zone.style.background = "var(--primary-glow)";
        });
        zone.addEventListener("dragleave", () => {
            zone.style.borderColor = "";
            zone.style.background = "";
        });
        zone.addEventListener("drop", (e) => {
            e.preventDefault();
            zone.style.borderColor = "";
            zone.style.background = "";

            const fileInputId = {
                newsImageDrop: "news_image",
                galImageDrop: "gal_image",
                docFileDrop: "doc_file"
            }[zoneId];

            const fileInput = document.getElementById(fileInputId);
            if (fileInput && e.dataTransfer.files.length > 0) {
                const dt = new DataTransfer();
                dt.items.add(e.dataTransfer.files[0]);
                fileInput.files = dt.files;
                fileInput.dispatchEvent(new Event("change"));
            }
        });
    });

    // ============================================================
    // 12. News Table Filter
    // ============================================================
    window.filterNewsTable = (type, btn) => {
        document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove("active"));
        if (btn) btn.classList.add("active");

        const rows = document.querySelectorAll("#newsTable tbody tr");
        rows.forEach(row => {
            if (type === "all" || row.dataset.type === type) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    };

    // ============================================================
    // 13. Feedback Filter
    // ============================================================
    window.filterFeedbackTable = (status, btn) => {
        // Find parent container's tab buttons
        const allBtns = btn ? btn.closest(".admin-card-header")?.querySelectorAll(".tab-btn") : [];
        allBtns.forEach(b => b.classList.remove("active"));
        if (btn) btn.classList.add("active");

        const cards = document.querySelectorAll(".feedback-item-card");
        cards.forEach(card => {
            if (status === "all" || card.dataset.status === status) {
                card.style.display = "";
            } else {
                card.style.display = "none";
            }
        });
    };

    // ============================================================
    // 14. Admin Avatar Preview (Settings)
    // ============================================================
    window.previewAdminAvatar = (input) => {
        const avatarImg = document.getElementById("adminAvatarImg");
        const avatarText = document.getElementById("adminAvatarText");

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                if (avatarImg) {
                    avatarImg.src = e.target.result;
                    avatarImg.style.display = "block";
                    avatarImg.style.borderRadius = "50%";
                }
                if (avatarText) avatarText.style.display = "none";
            };
            reader.readAsDataURL(input.files[0]);
        }
    };

    // ============================================================
    // 15. Password Visibility Toggle
    // ============================================================
    window.togglePasswordVis = (inputId, iconId) => {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;
        if (input.type === "password") {
            input.type = "text";
            icon.className = "fa-solid fa-eye-slash";
        } else {
            input.type = "password";
            icon.className = "fa-solid fa-eye";
        }
    };

    // ============================================================
    // 16. Auto-close Alert Messages
    // ============================================================
    const adminAlert = document.getElementById("adminAlert");
    if (adminAlert) {
        setTimeout(() => {
            adminAlert.style.transition = "opacity 0.5s ease, transform 0.5s ease";
            adminAlert.style.opacity = "0";
            adminAlert.style.transform = "translateY(-10px)";
            setTimeout(() => adminAlert.remove(), 500);
        }, 4000);
    }

    // ============================================================
    // 17. Keyboard ESC to close any open modal
    // ============================================================
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            document.querySelectorAll(".modal-overlay.active").forEach(m => m.classList.remove("active"));
        }
    });

});
