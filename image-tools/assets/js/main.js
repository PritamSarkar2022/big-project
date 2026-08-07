/**
 * ImageTools Pro - Main JavaScript File
 * Professional 2010 Era Design
 */

// Utility functions
var ImageTools = {
    init: function() {
        this.setupDragDrop();
        this.setupNavigation();
    },
    
    setupDragDrop: function() {
        var uploadArea = document.getElementById('uploadArea');
        if (!uploadArea) return;
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function(eventName) {
            uploadArea.addEventListener(eventName, ImageTools.preventDefaults, false);
        });
        
        ['dragenter', 'dragover'].forEach(function(eventName) {
            uploadArea.addEventListener(eventName, function() {
                uploadArea.style.background = '#ecf0f1';
                uploadArea.style.borderColor = '#2980b9';
            }, false);
        });
        
        ['dragleave', 'drop'].forEach(function(eventName) {
            uploadArea.addEventListener(eventName, function() {
                uploadArea.style.background = '#f8f9fa';
                uploadArea.style.borderColor = '#3498db';
            }, false);
        });
        
        uploadArea.addEventListener('drop', function(e) {
            var dt = e.dataTransfer;
            var files = dt.files;
            if (files.length > 0) {
                document.getElementById('fileInput').files = files;
                handleFileSelect({files: files});
            }
        }, false);
    },
    
    preventDefaults: function(e) {
        e.preventDefault();
        e.stopPropagation();
    },
    
    setupNavigation: function() {
        // Smooth transitions for navigation
        var links = document.querySelectorAll('.sidebar-menu a, .nav a');
        links.forEach(function(link) {
            link.addEventListener('click', function(e) {
                // Add active state handling
            });
        });
    }
};

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        ImageTools.init();
    });
} else {
    ImageTools.init();
}
