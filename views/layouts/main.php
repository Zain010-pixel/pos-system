<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/manzar-pos/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en" class="theme-transition">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title ?? 'Dashboard'; ?> - Manzar Computer POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <!-- FOUC Prevention - Apply theme before DOM renders -->
    <script>
        // Aurora Theme Engine - Advanced Theme Management System
        (function() {
            'use strict';
            
            const ThemeEngine = {
                // Theme configuration
                config: {
                    storageKey: 'auroraNeonTheme',
                    defaultTheme: 'dark',
                    themes: ['dark', 'light'],
                    transitionDuration: 300
                },
                
                // Initialize theme engine
                init: function() {
                    // Apply theme immediately to prevent FOUC
                    this.applyTheme(this.getStoredTheme());
                    
                    // Set up event listeners
                    this.setupEventListeners();
                    
                    // Update UI elements
                    this.updateThemeToggle();
                    this.updateActiveNavigation();
                    
                    // Dispatch ready event
                    this.dispatchThemeEvent('themeReady');
                },
                
                // Get stored theme from localStorage
                getStoredTheme: function() {
                    try {
                        const stored = localStorage.getItem(this.config.storageKey);
                        return stored && this.config.themes.includes(stored) ? stored : this.config.defaultTheme;
                    } catch (e) {
                        console.warn('ThemeEngine: Unable to access localStorage');
                        return this.config.defaultTheme;
                    }
                },
                
                // Apply theme to DOM
                applyTheme: function(theme) {
                    if (!this.config.themes.includes(theme)) {
                        theme = this.config.defaultTheme;
                    }
                    
                    console.log('ThemeEngine: Applying theme:', theme);
                    
                    // Set data attribute
                    document.documentElement.setAttribute('data-theme', theme);
                    
                    // Set class for backward compatibility
                    document.documentElement.classList.toggle('dark', theme === 'dark');
                    
                    console.log('ThemeEngine: Set data-theme to', document.documentElement.getAttribute('data-theme'));
                    
                    // Add transition class
                    document.body.classList.add('theme-transition');
                    
                    // Remove transition class after animation
                    setTimeout(() => {
                        document.body.classList.remove('theme-transition');
                    }, this.config.transitionDuration);
                    
                    // Store theme
                    this.storeTheme(theme);
                    
                    // Update UI
                    this.updateThemeToggle();
                    
                    // Dispatch theme change event
                    this.dispatchThemeEvent('themeChanged', { theme: theme });
                },
                
                // Store theme in localStorage
                storeTheme: function(theme) {
                    try {
                        localStorage.setItem(this.config.storageKey, theme);
                    } catch (e) {
                        console.warn('ThemeEngine: Unable to store theme');
                    }
                },
                
                // Toggle between themes
                toggle: function() {
                    const currentTheme = this.getCurrentTheme();
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    
                    console.log('ThemeEngine: Toggling from', currentTheme, 'to', newTheme);
                    
                    this.applyTheme(newTheme);
                },
                
                // Get current theme
                getCurrentTheme: function() {
                    return document.documentElement.getAttribute('data-theme') || this.config.defaultTheme;
                },
                
                // Update theme toggle button UI
                updateThemeToggle: function() {
                    const theme = this.getCurrentTheme();
                    const icon = document.getElementById('themeIcon');
                    const text = document.getElementById('themeText');
                    const toggle = document.querySelector('.theme-toggle');
                    
                    console.log('ThemeEngine: Updating toggle UI for theme:', theme);
                    
                    if (icon) {
                        icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                        console.log('ThemeEngine: Updated icon to', icon.className);
                    }
                    
                    if (text) {
                        text.textContent = theme === 'dark' ? 'Light' : 'Dark';
                        console.log('ThemeEngine: Updated text to', text.textContent);
                    }
                    
                    if (toggle) {
                        toggle.setAttribute('aria-label', `Switch to ${theme === 'dark' ? 'Light' : 'Dark'} Mode`);
                        toggle.setAttribute('title', `Switch to ${theme === 'dark' ? 'Light' : 'Dark'} Mode`);
                    }
                },
                
                // Update active navigation state
                updateActiveNavigation: function() {
                    const currentPath = window.location.pathname;
                    const navLinks = document.querySelectorAll('.nav-link');
                    
                    navLinks.forEach(link => {
                        link.classList.remove('nav-active');
                        const href = link.getAttribute('href');
                        if (href && currentPath.includes(href)) {
                            link.classList.add('nav-active');
                        }
                    });
                },
                
                // Setup event listeners
                setupEventListeners: function() {
                    // Theme toggle button - multiple approaches
                    const toggleBtn = document.querySelector('.theme-toggle');
                    
                    if (toggleBtn) {
                        console.log('ThemeEngine: Found toggle button:', toggleBtn);
                        
                        // Remove existing listeners
                        toggleBtn.removeEventListener('click', this.toggle);
                        
                        // Add click listener with preventDefault
                        toggleBtn.addEventListener('click', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            console.log('ThemeEngine: Button clicked!');
                            this.toggle();
                        });
                        
                        // Also try onclick as backup
                        toggleBtn.onclick = (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            console.log('ThemeEngine: Button onclick fired!');
                            this.toggle();
                        };
                    } else {
                        console.error('ThemeEngine: Toggle button not found!');
                    }
                    
                    // Try to find button by ID if class doesn't work
                    setTimeout(() => {
                        const btnByClass = document.querySelector('.theme-toggle');
                        const btnById = document.getElementById('themeToggle');
                        
                        console.log('ThemeEngine: Button search results:');
                        console.log('- By class:', btnByClass);
                        console.log('- By ID:', btnById);
                        
                        if (btnByClass) {
                            btnByClass.addEventListener('click', (e) => {
                                e.preventDefault();
                                console.log('ThemeEngine: Fallback click handler triggered!');
                                this.toggle();
                            });
                        }
                    }, 500);
                    
                    // Keyboard shortcut (Ctrl/Cmd + Shift + T)
                    document.addEventListener('keydown', (e) => {
                        if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === 'T') {
                            e.preventDefault();
                            console.log('ThemeEngine: Keyboard shortcut triggered!');
                            this.toggle();
                        }
                    });
                    
                    // Listen for system theme changes
                    if (window.matchMedia) {
                        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
                        mediaQuery.addListener((e) => {
                            // Only auto-switch if user hasn't manually set a preference
                            if (!localStorage.getItem(this.config.storageKey)) {
                                this.applyTheme(e.matches ? 'dark' : 'light');
                            }
                        });
                    }
                    
                    // Update navigation on page changes
                    window.addEventListener('popstate', () => {
                        this.updateActiveNavigation();
                    });
                },
                
                // Dispatch custom theme events
                dispatchThemeEvent: function(eventName, detail = {}) {
                    const event = new CustomEvent(eventName, { detail });
                    document.dispatchEvent(event);
                },
                
                // Public API methods
                setTheme: function(theme) {
                    this.applyTheme(theme);
                },
                
                resetTheme: function() {
                    localStorage.removeItem(this.config.storageKey);
                    this.applyTheme(this.config.defaultTheme);
                },
                
                getThemeInfo: function() {
                    return {
                        current: this.getCurrentTheme(),
                        available: this.config.themes,
                        stored: this.getStoredTheme(),
                        system: window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)').matches : null
                    };
                }
            };
            
            // Initialize immediately
            ThemeEngine.init();
            
            // Make available globally
            window.ThemeEngine = ThemeEngine;
            
            // Global theme toggle function for backward compatibility
            window.toggleTheme = () => ThemeEngine.toggle();
            
            // Manual test function for debugging
            window.testTheme = function() {
                console.log('=== THEME DEBUG INFO ===');
                console.log('Current theme:', ThemeEngine.getCurrentTheme());
                console.log('Stored theme:', ThemeEngine.getStoredTheme());
                console.log('Theme info:', ThemeEngine.getThemeInfo());
                console.log('DOM data-theme:', document.documentElement.getAttribute('data-theme'));
                console.log('DOM dark class:', document.documentElement.classList.contains('dark'));
                console.log('Button icon:', document.getElementById('themeIcon')?.className);
                console.log('Button text:', document.getElementById('themeText')?.textContent);
                console.log('========================');
            };
            
            // Force light mode function
            window.forceLightMode = function() {
                console.log('Force applying light mode...');
                document.documentElement.setAttribute('data-theme', 'light');
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
                localStorage.setItem('auroraNeonTheme', 'light');
                ThemeEngine.updateThemeToggle();
                
                console.log('Light mode forced!');
                testTheme();
            };
            
            // Force dark mode function
            window.forceDarkMode = function() {
                console.log('Force applying dark mode...');
                document.documentElement.setAttribute('data-theme', 'dark');
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
                localStorage.setItem('auroraNeonTheme', 'dark');
                ThemeEngine.updateThemeToggle();
                console.log('Dark mode forced!');
                testTheme();
            };
            
            // Super force light mode function
            window.superForceLightMode = function() {
                console.log('SUPER FORCE LIGHT MODE ACTIVATED!');
                
                // Set theme attributes
                document.documentElement.setAttribute('data-theme', 'light');
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
                localStorage.setItem('auroraNeonTheme', 'light');
                
                // Force body background
                document.body.style.background = '#f8fafc';
                document.body.style.backgroundColor = '#f8fafc';
                
                // Force aurora background
                const auroraBg = document.querySelector('.aurora-bg');
                if (auroraBg) {
                    auroraBg.style.background = 'linear-gradient(135deg, #f8fafc 0%, #f1f5f9 50%, #e2e8f0 100%)';
                    console.log('Aurora background forced to light mode');
                }
                
                // Force all glass cards to white
                const glassCards = document.querySelectorAll('.glass-card');
                glassCards.forEach(card => {
                    card.style.background = 'rgba(255, 255, 255, 0.8)';
                    card.style.backgroundColor = 'rgba(255, 255, 255, 0.8)';
                });
                
                // Force sidebar and header
                const sidebar = document.querySelector('aside');
                const header = document.querySelector('header');
                if (sidebar) {
                    sidebar.style.background = 'rgba(255, 255, 255, 0.9)';
                    sidebar.style.backgroundColor = 'rgba(255, 255, 255, 0.9)';
                }
                if (header) {
                    header.style.background = 'rgba(255, 255, 255, 0.9)';
                    header.style.backgroundColor = 'rgba(255, 255, 255, 0.9)';
                }
                
                // Update button
                const icon = document.getElementById('themeIcon');
                const text = document.getElementById('themeText');
                if (icon) icon.className = 'fas fa-moon';
                if (text) text.textContent = 'Dark';
                
                console.log('SUPER FORCE LIGHT MODE COMPLETE!');
                testTheme();
            };
        })();
    </script>
    
    <style>
        /* Aurora Mesh Background - Multi-layered Gradient System */
        .aurora-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-attachment: fixed;
            background: 
                radial-gradient(circle at 20% 20%, rgba(124, 58, 237, 0.4) 0%, transparent 60%),
                radial-gradient(circle at 80% 30%, rgba(6, 182, 212, 0.4) 0%, transparent 60%),
                radial-gradient(circle at 30% 80%, rgba(217, 70, 239, 0.4) 0%, transparent 60%),
                radial-gradient(circle at 70% 70%, rgba(30, 64, 175, 0.4) 0%, transparent 60%),
                linear-gradient(135deg, #020617 0%, #0f172a 50%, #1e293b 100%);
            z-index: -1;
        }
        
        /* Light mode aurora background - more specific */
        html[data-theme="light"] .aurora-bg,
        [data-theme="light"] .aurora-bg {
            background: 
                radial-gradient(circle at 20% 20%, rgba(124, 58, 237, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 80% 30%, rgba(6, 182, 212, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 30% 80%, rgba(217, 70, 239, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 70% 70%, rgba(30, 64, 175, 0.1) 0%, transparent 60%),
                linear-gradient(135deg, #f8fafc 0%, #f1f5f9 50%, #e2e8f0 100%) !important;
        }
        
        /* Force light mode backgrounds */
        html[data-theme="light"] body,
        [data-theme="light"] body {
            background: #f8fafc !important;
            background-color: #f8fafc !important;
        }
        
        html[data-theme="light"] main,
        [data-theme="light"] main {
            background: transparent !important;
            background-color: transparent !important;
        }
        
        /* Override ALL light mode styles in dark mode */
        html[data-theme="dark"] *,
        html[data-theme="dark"] * {
            background-color: transparent !important;
            background: transparent !important;
        }
        
        /* Then restore specific dark mode backgrounds */
        html[data-theme="dark"] .aurora-bg,
        html[data-theme="dark"] .aurora-bg {
            background: 
                radial-gradient(circle at 20% 20%, rgba(124, 58, 237, 0.4) 0%, transparent 60%),
                radial-gradient(circle at 80% 30%, rgba(6, 182, 212, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 30% 80%, rgba(217, 70, 239, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 70% 70%, rgba(30, 64, 175, 0.1) 0%, transparent 60%),
                linear-gradient(135deg, #020617 0%, #0f172a 50%, #1e293b 100%) !important;
        }
        
        html[data-theme="light"] .glass-card,
        [data-theme="light"] .glass-card {
            background: rgba(255, 255, 255, 0.8) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 
                0 0 15px rgba(59, 130, 246, 0.2),
                0 8px 32px rgba(0, 0, 0, 0.1) !important;
        }
        
        html[data-theme="light"] aside,
        [data-theme="light"] aside,
        html[data-theme="light"] header,
        [data-theme="light"] header {
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 
                0 0 20px rgba(59, 130, 246, 0.1),
                0 8px 32px rgba(0, 0, 0, 0.1) !important;
        }
        
        html[data-theme="light"] table,
        [data-theme="light"] table {
            background: rgba(255, 255, 255, 0.7) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 0 0 15px rgba(59, 130, 246, 0.1) !important;
        }
        
        html[data-theme="light"] th,
        [data-theme="light"] th {
            background: rgba(255, 255, 255, 0.9) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
        }
        
        html[data-theme="light"] td,
        [data-theme="light"] td {
            background: rgba(255, 255, 255, 0.5) !important;
            border: 1px solid rgba(59, 130, 246, 0.1) !important;
        }
        
        html[data-theme="light"] input,
        [data-theme="light"] input,
        html[data-theme="light"] textarea,
        [data-theme="light"] textarea,
        html[data-theme="light"] select,
        [data-theme="light"] select {
            background: rgba(255, 255, 255, 0.8) !important;
            color: #1e293b !important;
            border: 1px solid rgba(59, 130, 246, 0.3) !important;
        }
        
        html[data-theme="light"] .modal-content,
        [data-theme="light"] .modal-content {
            background: rgba(255, 255, 255, 0.95) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
        }
        
        html[data-theme="light"] .dropdown-menu,
        [data-theme="light"] .dropdown-menu {
            background: rgba(255, 255, 255, 0.95) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
        }
        
        .aurora-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 15% 25%, rgba(124, 58, 237, 0.6) 0%, transparent 70%),
                radial-gradient(circle at 85% 35%, rgba(6, 182, 212, 0.6) 0%, transparent 70%),
                radial-gradient(circle at 25% 75%, rgba(217, 70, 239, 0.6) 0%, transparent 70%),
                radial-gradient(circle at 75% 65%, rgba(30, 64, 175, 0.6) 0%, transparent 70%);
            filter: blur(40px);
            animation: auroraWave 25s ease-in-out infinite;
        }
        
        .aurora-bg::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 25% 15%, rgba(124, 58, 237, 0.3) 0%, transparent 80%),
                radial-gradient(circle at 75% 25%, rgba(6, 182, 212, 0.3) 0%, transparent 80%),
                radial-gradient(circle at 35% 85%, rgba(217, 70, 239, 0.3) 0%, transparent 80%),
                radial-gradient(circle at 65% 75%, rgba(30, 64, 175, 0.3) 0%, transparent 80%);
            filter: blur(60px);
            animation: auroraWave 30s ease-in-out infinite reverse;
        }
        
        @keyframes auroraWave {
            0%, 100% { 
                transform: translate(0, 0) rotate(0deg) scale(1);
                opacity: 0.8;
            }
            25% { 
                transform: translate(30px, -20px) rotate(90deg) scale(1.1);
                opacity: 0.9;
            }
            50% { 
                transform: translate(-20px, 30px) rotate(180deg) scale(0.9);
                opacity: 1;
            }
            75% { 
                transform: translate(-30px, -10px) rotate(270deg) scale(1.05);
                opacity: 0.85;
            }
        }
        
        /* Advanced Glassmorphism UI System */
        .glass-card {
            background: rgba(15, 23, 42, 0.65) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 
                0 0 15px rgba(6, 182, 212, 0.3),
                0 8px 32px rgba(0, 0, 0, 0.3),
                inset 0 0 15px rgba(255, 255, 255, 0.05) !important;
            border-radius: 12px !important;
        }
        
        /* Enhanced Glassmorphism for Sidebar */
        [data-theme="dark"] aside {
            background: rgba(15, 23, 42, 0.75) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 
                0 0 20px rgba(6, 182, 212, 0.2),
                0 8px 32px rgba(0, 0, 0, 0.4) !important;
        }
        
        /* Enhanced Glassmorphism for Header */
        [data-theme="dark"] header {
            background: rgba(15, 23, 42, 0.75) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 
                0 0 20px rgba(6, 182, 212, 0.2),
                0 8px 32px rgba(0, 0, 0, 0.4) !important;
        }
        
        /* Enhanced Glassmorphism for Tables */
        [data-theme="dark"] table {
            background: rgba(15, 23, 42, 0.6) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 0 15px rgba(6, 182, 212, 0.2) !important;
        }
        
        [data-theme="dark"] th {
            background: rgba(15, 23, 42, 0.8) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
        }
        
        [data-theme="dark"] td {
            background: rgba(15, 23, 42, 0.4) !important;
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
        }
        
        /* Enhanced Glassmorphism for Forms */
        [data-theme="dark"] input,
        [data-theme="dark"] textarea,
        [data-theme="dark"] select {
            background: rgba(15, 23, 42, 0.7) !important;
            backdrop-filter: blur(10px) !important;
            -webkit-backdrop-filter: blur(10px) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            box-shadow: 0 0 10px rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Enhanced Glassmorphism for Modals */
        [data-theme="dark"] .modal-content {
            background: rgba(15, 23, 42, 0.85) !important;
            backdrop-filter: blur(25px) !important;
            -webkit-backdrop-filter: blur(25px) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            box-shadow: 
                0 0 25px rgba(6, 182, 212, 0.3),
                0 8px 32px rgba(0, 0, 0, 0.5) !important;
        }
        
        /* Enhanced Glassmorphism for Dropdowns */
        [data-theme="dark"] .dropdown-menu {
            background: rgba(15, 23, 42, 0.8) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            box-shadow: 0 0 20px rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="light"] .aurora-bg::after {
            background: radial-gradient(circle, rgba(186, 230, 253, 0.2) 0%, transparent 70%);
        }
        
        /* Glassmorphism Cards */
        .glass-card {
            backdrop-filter: blur(12px);
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        
        [data-theme="light"] .glass-card {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(59, 130, 246, 0.1);
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.1);
        }
        
        /* Fix all white backgrounds in dark mode */
        [data-theme="dark"] .bg-white,
        [data-theme="dark"] .bg-gray-50,
        [data-theme="dark"] .bg-gray-100,
        [data-theme="dark"] .bg-gray-200,
        [data-theme="dark"] .bg-gray-300 {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Fix specific element backgrounds */
        [data-theme="dark"] body {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] main {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] header {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        [data-theme="dark"] aside {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        [data-theme="dark"] .modal,
        [data-theme="dark"] .dropdown-menu,
        [data-theme="dark"] .popover {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix table backgrounds */
        [data-theme="dark"] table {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] thead {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        [data-theme="dark"] tbody {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] tr {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] tbody tr:hover {
            background-color: rgba(6, 182, 212, 0.1) !important;
        }
        
        /* Fix form backgrounds */
        [data-theme="dark"] .form-control,
        [data-theme="dark"] .form-select {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.4) !important;
            color: #f8fafc !important;
        }
        
        /* Fix card backgrounds */
        [data-theme="dark"] .card,
        [data-theme="dark"] .panel,
        [data-theme="dark"] .well {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Header Redesign - Enhanced Glassmorphism */
        header {
            height: 70px !important;
            background: rgba(15, 23, 42, 0.8) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1) !important;
        }
        
        /* Enhanced Menu Button */
        header button {
            padding: 12px 16px !important;
            font-size: 18px !important;
            border-radius: 8px !important;
            background: rgba(6, 182, 212, 0.1) !important;
            border: 1px solid rgba(6, 182, 212, 0.3) !important;
            transition: all 0.3s ease !important;
            margin-left: 16px !important;
        }
        
        header button:hover {
            background: rgba(6, 182, 212, 0.2) !important;
            border-color: rgba(6, 182, 212, 0.5) !important;
            box-shadow: 0 0 15px rgba(6, 182, 212, 0.4) !important;
            transform: translateY(-2px) !important;
        }
        
        /* Professional Clock Component - Fixed Positioning */
        .clock-container {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            position: absolute !important;
            top: 50% !important;
            right: 80px !important;
            transform: translateY(-50%) !important;
            padding: 8px 16px !important;
            background: rgba(15, 23, 42, 0.6) !important;
            backdrop-filter: blur(10px) !important;
            -webkit-backdrop-filter: blur(10px) !important;
            border: 1px solid rgba(6, 182, 212, 0.3) !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2) !important;
            z-index: 10 !important;
        }
        
        .clock-time {
            font-family: 'JetBrains Mono', 'Courier New', monospace !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
            color: #FFFFFF !important;
            letter-spacing: 1px !important;
        }
        
        .clock-date {
            font-family: 'Inter', sans-serif !important;
            font-size: 0.75rem !important;
            font-weight: 500 !important;
            color: #94A3B8 !important;
            margin-top: 2px !important;
        }
        
        /* Light mode header styling */
        [data-theme="light"] header {
            background: rgba(255, 255, 255, 0.9) !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="light"] .clock-container {
            background: rgba(255, 255, 255, 0.8) !important;
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        /* Global Neon Aurora Numerical Input Styling */
        input[type="number"],
        input[type="tel"],
        input[type="quantity"],
        input[type="price"],
        input[type="amount"],
        .numeric-input {
            background: rgba(15, 23, 42, 0.8) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 2px solid rgba(6, 182, 212, 0.3) !important;
            border-radius: 12px !important;
            color: #FFFFFF !important;
            font-size: 1rem !important;
            font-weight: 500 !important;
            padding: 12px 16px !important;
            transition: all 0.3s ease !important;
            box-shadow: 
                0 0 15px rgba(6, 182, 212, 0.3),
                0 4px 20px rgba(0, 0, 0, 0.2) !important;
            outline: none !important;
            step: 'any' !important;
            
            /* Hide spinners completely */
            -moz-appearance: textfield !important;
            -webkit-appearance: none !important;
            appearance: none !important;
            
            /* Electric Cyan caret for high visibility */
            caret-color: #00f3ff !important;
            
            /* Text alignment and padding */
            text-align: left !important;
            padding-left: 16px !important;
            padding-right: 16px !important;
            
            /* Remove number input arrows */
            &::-webkit-outer-spin-button,
            &::-webkit-inner-spin-button {
                -webkit-appearance: none !important;
                margin: 0 !important;
                display: none !important;
            }
            
            &::-moz-number-spin-box {
                display: none !important;
            }
        }
        
        input[type="number"]:focus,
        input[type="tel"]:focus,
        input[type="quantity"]:focus,
        input[type="price"]:focus,
        input[type="amount"]:focus,
        .numeric-input:focus {
            background: rgba(15, 23, 42, 0.9) !important;
            border: 1px solid #00f3ff !important;
            border-color: rgba(0, 243, 255, 0.8) !important;
            box-shadow: 
                0 0 20px rgba(6, 182, 212, 0.5),
                0 0 30px rgba(6, 182, 212, 0.3),
                0 8px 40px rgba(6, 182, 212, 0.2),
                0 0 15px rgba(0, 243, 255, 0.4) !important;
            transform: translateY(-2px) scale(1.02) !important;
            outline: none !important;
        }
        
        /* Light mode numerical inputs */
        [data-theme="light"] input[type="number"],
        [data-theme="light"] input[type="tel"],
        [data-theme="light"] input[type="quantity"],
        [data-theme="light"] input[type="price"],
        [data-theme="light"] input[type="amount"],
        [data-theme="light"] .numeric-input {
            background: rgba(255, 255, 255, 0.9) !important;
            border-color: rgba(59, 130, 246, 0.3) !important;
            color: #1e293b !important;
            caret-color: #00f3ff !important;
            box-shadow: 
                0 0 20px rgba(59, 130, 246, 0.4),
                0 4px 20px rgba(0, 0, 0, 0.2) !important;
        }
        
        [data-theme="light"] input[type="number"]:focus,
        [data-theme="light"] input[type="tel"]:focus,
        [data-theme="light"] input[type="quantity"]:focus,
        [data-theme="light"] input[type="price"]:focus,
        [data-theme="light"] input[type="amount"]:focus,
        [data-theme="light"] .numeric-input:focus {
            background: rgba(255, 255, 255, 0.95) !important;
            border: 1px solid #00f3ff !important;
            border-color: rgba(0, 243, 255, 0.8) !important;
            box-shadow: 
                0 0 25px rgba(59, 130, 246, 0.5),
                0 8px 30px rgba(59, 130, 246, 0.3),
                0 0 15px rgba(0, 243, 255, 0.4) !important;
            transform: translateY(-2px) scale(1.02) !important;
        }
        
        /* Additional spinner hiding for all browsers */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
            display: none !important;
        }
        
        input[type="number"]::-moz-number-spin-box {
            display: none !important;
        }
        
        input[type="number"] {
            -moz-appearance: textfield !important;
        }
        
        [data-theme="light"] .clock-time {
            color: #1e293b !important;
        }
        
        [data-theme="light"] .clock-date {
            color: #64748b !important;
        }
        
        /* Sidebar Toggle Logic */
        .sidebar-collapsed aside {
            width: 0 !important;
            overflow: hidden !important;
        }
        
        .sidebar-collapsed main {
            margin-left: 0 !important;
        }
        
        aside {
            transition: width 0.3s ease-in-out !important;
        }
        
        main {
            transition: margin-left 0.3s ease-in-out !important;
        }
        
        /* Ensure proper content spacing and prevent overlap */
        .p-4 {
            position: relative;
            z-index: 1;
        }
        
        /* Fix modal backdrop z-index */
        .modal-backdrop {
            z-index: 9998 !important;
        }
        
        /* Fix alert backgrounds */
        [data-theme="dark"] .alert-success,
        [data-theme="dark"] .alert-info,
        [data-theme="dark"] .alert-warning,
        [data-theme="dark"] .alert-danger {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix button backgrounds */
        [data-theme="dark"] .btn-default,
        [data-theme="dark"] .btn-secondary {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.4) !important;
            color: #f8fafc !important;
        }
        
        /* Fix pagination */
        [data-theme="dark"] .pagination > li > a,
        [data-theme="dark"] .pagination > li > span {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.4) !important;
            color: #f8fafc !important;
        }
        
        /* Fix badges */
        [data-theme="dark"] .badge {
            background-color: rgba(6, 182, 212, 0.2) !important;
            color: #f8fafc !important;
        }
        
        /* Fix list groups */
        [data-theme="dark"] .list-group-item {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Fix dropdowns */
        [data-theme="dark"] .dropdown-menu {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] .dropdown-item {
            background-color: transparent !important;
            color: #f8fafc !important;
        }
        
        [data-theme="dark"] .dropdown-item:hover {
            background-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Fix additional white backgrounds */
        [data-theme="dark"] .bg-light,
        [data-theme="dark"] .bg-info,
        [data-theme="dark"] .bg-warning,
        [data-theme="dark"] .bg-success,
        [data-theme="dark"] .bg-primary,
        [data-theme="dark"] .bg-secondary {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix specific component backgrounds */
        [data-theme="dark"] .jumbotron,
        [data-theme="dark"] .thumbnail,
        [data-theme="dark"] .media,
        [data-theme="dark"] .media-body {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix nav and tabs */
        [data-theme="dark"] .nav-tabs,
        [data-theme="dark"] .nav-pills,
        [data-theme="dark"] .navbar {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] .nav-tabs > li > a,
        [data-theme="dark"] .nav-pills > li > a {
            background-color: rgba(15, 23, 42, 0.6) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
            color: #f8fafc !important;
        }
        
        [data-theme="dark"] .nav-tabs > li > a:hover,
        [data-theme="dark"] .nav-pills > li > a:hover {
            background-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Fix progress bars */
        [data-theme="dark"] .progress {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix breadcrumbs */
        [data-theme="dark"] .breadcrumb {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix page headers */
        [data-theme="dark"] .page-header {
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix wells */
        [data-theme="dark"] .well {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Fix thumbnails */
        [data-theme="dark"] .thumbnail {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Fix panels */
        [data-theme="dark"] .panel {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] .panel-heading {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] .panel-footer {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix modals */
        [data-theme="dark"] .modal-content {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] .modal-header,
        [data-theme="dark"] .modal-footer {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix popovers */
        [data-theme="dark"] .popover {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] .popover-title {
            background-color: rgba(15, 23, 42, 0.8) !important;
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Fix tooltips */
        [data-theme="dark"] .tooltip-inner {
            background-color: rgba(15, 23, 42, 0.9) !important;
            color: #f8fafc !important;
        }
        
        /* Fix carousel */
        [data-theme="dark"] .carousel {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] .carousel-control {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix accordion */
        [data-theme="dark"] .panel-group .panel-heading {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix list groups */
        [data-theme="dark"] .list-group {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix responsive utilities */
        [data-theme="dark"] .visible-xs,
        [data-theme="dark"] .visible-sm,
        [data-theme="dark"] .visible-md,
        [data-theme="dark"] .visible-lg {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Universal catch-all for any remaining white backgrounds */
        [data-theme="dark"] [class*="bg-"] {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        [data-theme="dark"] [style*="background: white"],
        [data-theme="dark"] [style*="background: #fff"],
        [data-theme="dark"] [style*="background-color: white"],
        [data-theme="dark"] [style*="background-color: #fff"] {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        [data-theme="dark"] [style*="background: rgb(255"],
        [data-theme="dark"] [style*="background-color: rgb(255"] {
            background-color: rgba(15, 23, 42, 0.8) !important;
        }
        
        /* Fix any element with inline white background */
        [data-theme="dark"] * {
            background-color: transparent !important;
        }
        
        /* Re-apply glass-card backgrounds */
        [data-theme="dark"] .glass-card {
            background-color: rgba(15, 23, 42, 0.7) !important;
        }
        
        [data-theme="dark"] .glass-card * {
            background-color: transparent !important;
        }
        
        /* Ensure main layout elements have proper backgrounds */
        [data-theme="dark"] main,
        [data-theme="dark"] .main-content {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] .container,
        [data-theme="dark"] .container-fluid {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] .row,
        [data-theme="dark"] .col,
        [data-theme="dark"] [class*="col-"] {
            background-color: transparent !important;
        }
        
        /* Fix any remaining white elements */
        [data-theme="dark"] .white,
        [data-theme="dark"] [class*="white"] {
            background-color: rgba(15, 23, 42, 0.8) !important;
            color: #f8fafc !important;
        }
        
        /* Ensure transparency for nested elements */
        [data-theme="dark"] .glass-card > * {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] .glass-card .glass-card {
            background-color: rgba(15, 23, 42, 0.6) !important;
        }
        
        /* Neon Borders */
        .neon-border {
            border: 1px solid rgba(6, 182, 212, 0.4);
            box-shadow: 0 0 15px rgba(6, 182, 212, 0.4), inset 0 0 15px rgba(6, 182, 212, 0.1);
        }
        
        .neon-border-purple {
            border: 1px solid rgba(126, 34, 206, 0.4);
            box-shadow: 0 0 15px rgba(126, 34, 206, 0.4), inset 0 0 15px rgba(126, 34, 206, 0.1);
        }
        
        /* Remove universal border system - restore clean appearance */
        * {
            border: none !important;
        }
        
        /* Only add borders where needed for structure */
        table {
            border-collapse: collapse !important;
        }
        
        table th,
        table td {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] table th,
        [data-theme="dark"] table td {
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Form element borders only */
        input,
        textarea,
        select {
            border: 1px solid rgba(0, 0, 0, 0.2) !important;
        }
        
        [data-theme="dark"] input,
        [data-theme="dark"] textarea,
        [data-theme="dark"] select {
            border-color: rgba(6, 182, 212, 0.4) !important;
        }
        
        input:focus,
        textarea:focus,
        select:focus {
            outline: none !important;
            border-color: rgba(59, 130, 246, 0.5) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }
        
        [data-theme="dark"] input:focus,
        [data-theme="dark"] textarea:focus,
        [data-theme="dark"] select:focus {
            border-color: rgba(6, 182, 212, 0.6) !important;
            box-shadow: 0 0 0 3px rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Card borders only */
        .card,
        .panel,
        .well {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .card,
        [data-theme="dark"] .panel,
        [data-theme="dark"] .well {
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Modal borders */
        .modal-content {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .modal-content {
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Dropdown borders */
        .dropdown-menu {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .dropdown-menu {
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Alert borders */
        .alert {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .alert {
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Pagination borders */
        .pagination > li > a,
        .pagination > li > span {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .pagination > li > a,
        [data-theme="dark"] .pagination > li > span {
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* List group borders */
        .list-group-item {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .list-group-item {
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Breadcrumb borders */
        .breadcrumb {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .breadcrumb {
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Thumbnail borders */
        .thumbnail {
            border: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .thumbnail {
            border-color: rgba(6, 182, 212, 0.2) !important;
        }
        
        /* Page header borders */
        .page-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="dark"] .page-header {
            border-color: rgba(6, 182, 212, 0.3) !important;
        }
        
        /* Danger Neon */
        .danger-neon {
            border: 2px solid #ef4444;
            color: white;
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.5);
        }
        
        [data-theme="dark"] .danger-neon {
            box-shadow: 0 0 25px rgba(239, 68, 68, 0.7), 0 0 50px rgba(239, 68, 68, 0.3);
        }
        
        /* Theme Transitions */
        .theme-transition,
        .theme-transition * {
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease, transform 0.2s ease !important;
        }
        
        /* Aurora Theme Engine - Enhanced Typography & Accessibility */
        [data-theme="dark"] * {
            color: #FFFFFF !important;
        }
        
        [data-theme="dark"] h1,
        [data-theme="dark"] h2,
        [data-theme="dark"] h3,
        [data-theme="dark"] h4,
        [data-theme="dark"] h5,
        [data-theme="dark"] h6 {
            color: #FFFFFF !important;
            font-weight: 700 !important;
            text-shadow: 0 0 10px rgba(6, 182, 212, 0.3) !important;
        }
        
        [data-theme="dark"] p,
        [data-theme="dark"] span,
        [data-theme="dark"] div,
        [data-theme="dark"] td,
        [data-theme="dark"] th,
        [data-theme="dark"] label {
            color: #FFFFFF !important;
            font-weight: 500 !important;
        }
        
        [data-theme="dark"] .text-secondary {
            color: #E2E8F0 !important;
        }
        
        [data-theme="dark"] .text-accent {
            color: #06B6D4 !important;
            font-weight: 600 !important;
        }
        
        [data-theme="dark"] input,
        [data-theme="dark"] textarea,
        [data-theme="dark"] select {
            color: #FFFFFF !important;
        }
        
        [data-theme="dark"] input::placeholder,
        [data-theme="dark"] textarea::placeholder {
            color: #94A3B8 !important;
        }
        
        /* Bright Mode Typography */
        [data-theme="light"] * {
            color: #1e293b !important;
        }
        
        [data-theme="light"] h1,
        [data-theme="light"] h2,
        [data-theme="light"] h3,
        [data-theme="light"] h4,
        [data-theme="light"] h5,
        [data-theme="light"] h6 {
            color: #1e293b !important;
            font-weight: 700 !important;
        }
        
        [data-theme="light"] p,
        [data-theme="light"] span,
        [data-theme="light"] div,
        [data-theme="light"] td,
        [data-theme="light"] th,
        [data-theme="light"] label {
            color: #1e293b !important;
            font-weight: 500 !important;
        }
        
        [data-theme="light"] .text-secondary {
            color: #64748b !important;
        }
        
        [data-theme="light"] .text-accent {
            color: #3b82f6 !important;
            font-weight: 600 !important;
        }
        
        /* Enhanced Button Visibility & Contrast */
        button, .btn, input[type="button"], input[type="submit"] {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important;
            color: #FFFFFF !important;
            border: 2px solid #60a5fa !important;
            box-shadow: 
                0 0 20px rgba(59, 130, 246, 0.5),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
            transform: translateY(0) !important;
        }
        
        button:hover, .btn:hover, input[type="button"]:hover, input[type="submit"]:hover {
            background: linear-gradient(135deg, #60a5fa, #3b82f6) !important;
            border-color: #93c5fd !important;
            box-shadow: 
                0 0 30px rgba(59, 130, 246, 0.7),
                0 6px 20px rgba(0, 0, 0, 0.4) !important;
            transform: translateY(-2px) !important;
        }
        
        button:active, .btn:active, input[type="button"]:active, input[type="submit"]:active {
            transform: translateY(0) !important;
            box-shadow: 
                0 0 15px rgba(59, 130, 246, 0.4),
                0 2px 10px rgba(0, 0, 0, 0.2) !important;
        }
        
        /* Primary Buttons */
        .btn-primary, .btn-blue, button[class*="primary"] {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important;
            border-color: #60a5fa !important;
            box-shadow: 
                0 0 25px rgba(59, 130, 246, 0.6),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
        }
        
        .btn-primary:hover, .btn-blue:hover, button[class*="primary"]:hover {
            background: linear-gradient(135deg, #60a5fa, #3b82f6) !important;
            box-shadow: 
                0 0 35px rgba(59, 130, 246, 0.8),
                0 6px 20px rgba(0, 0, 0, 0.4) !important;
        }
        
        /* Success Buttons */
        .btn-success, .btn-green, button[class*="success"], button[class*="green"] {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            border-color: #34d399 !important;
            box-shadow: 
                0 0 25px rgba(16, 185, 129, 0.6),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
        }
        
        .btn-success:hover, .btn-green:hover, button[class*="success"]:hover, button[class*="green"]:hover {
            background: linear-gradient(135deg, #34d399, #10b981) !important;
            box-shadow: 
                0 0 35px rgba(16, 185, 129, 0.8),
                0 6px 20px rgba(0, 0, 0, 0.4) !important;
        }
        
        /* Warning Buttons */
        .btn-warning, .btn-yellow, button[class*="warning"], button[class*="yellow"] {
            background: linear-gradient(135deg, #f59e0b, #d97706) !important;
            border-color: #fbbf24 !important;
            box-shadow: 
                0 0 25px rgba(245, 158, 11, 0.6),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
        }
        
        .btn-warning:hover, .btn-yellow:hover, button[class*="warning"]:hover, button[class*="yellow"]:hover {
            background: linear-gradient(135deg, #fbbf24, #f59e0b) !important;
            box-shadow: 
                0 0 35px rgba(245, 158, 11, 0.8),
                0 6px 20px rgba(0, 0, 0, 0.4) !important;
        }
        
        /* Info Buttons */
        .btn-info, .btn-cyan, button[class*="info"], button[class*="cyan"] {
            background: linear-gradient(135deg, #06b6d4, #0891b2) !important;
            border-color: #22d3ee !important;
            box-shadow: 
                0 0 25px rgba(6, 182, 212, 0.6),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
        }
        
        .btn-info:hover, .btn-cyan:hover, button[class*="info"]:hover, button[class*="cyan"]:hover {
            background: linear-gradient(135deg, #22d3ee, #06b6d4) !important;
            box-shadow: 
                0 0 35px rgba(6, 182, 212, 0.8),
                0 6px 20px rgba(0, 0, 0, 0.4) !important;
        }
        
        /* Dark mode button enhancements */
        [data-theme="dark"] button, 
        [data-theme="dark"] .btn, 
        [data-theme="dark"] input[type="button"], 
        [data-theme="dark"] input[type="submit"] {
            background: linear-gradient(135deg, #3b82f6, #1e40af) !important;
            border-color: #60a5fa !important;
            box-shadow: 
                0 0 25px rgba(59, 130, 246, 0.7),
                0 4px 15px rgba(0, 0, 0, 0.4) !important;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.3) !important;
        }
        
        [data-theme="dark"] button:hover, 
        [data-theme="dark"] .btn:hover, 
        [data-theme="dark"] input[type="button"]:hover, 
        [data-theme="dark"] input[type="submit"]:hover {
            background: linear-gradient(135deg, #60a5fa, #3b82f6) !important;
            box-shadow: 
                0 0 35px rgba(59, 130, 246, 0.9),
                0 6px 20px rgba(0, 0, 0, 0.5) !important;
            text-shadow: 0 0 15px rgba(255, 255, 255, 0.5) !important;
        }
        
        /* Light mode button enhancements */
        [data-theme="light"] button, 
        [data-theme="light"] .btn, 
        [data-theme="light"] input[type="button"], 
        [data-theme="light"] input[type="submit"] {
            background: linear-gradient(135deg, #4f46e5, #3730a3) !important;
            border-color: #818cf8 !important;
            box-shadow: 
                0 0 20px rgba(79, 70, 229, 0.4),
                0 4px 15px rgba(0, 0, 0, 0.2) !important;
            text-shadow: 0 0 8px rgba(255, 255, 255, 0.2) !important;
        }
        
        [data-theme="light"] button:hover, 
        [data-theme="light"] .btn:hover, 
        [data-theme="light"] input[type="button"]:hover, 
        [data-theme="light"] input[type="submit"]:hover {
            background: linear-gradient(135deg, #6366f1, #4f46e5) !important;
            box-shadow: 
                0 0 30px rgba(79, 70, 229, 0.6),
                0 6px 20px rgba(0, 0, 0, 0.3) !important;
            text-shadow: 0 0 12px rgba(255, 255, 255, 0.3) !important;
        }
        
        /* Small buttons */
        .btn-sm, button[class*="sm"] {
            padding: 6px 12px !important;
            font-size: 0.875rem !important;
            box-shadow: 
                0 0 15px rgba(59, 130, 246, 0.4),
                0 2px 8px rgba(0, 0, 0, 0.2) !important;
        }
        
        /* Large buttons */
        .btn-lg, button[class*="lg"] {
            padding: 12px 24px !important;
            font-size: 1.125rem !important;
            box-shadow: 
                0 0 30px rgba(59, 130, 246, 0.6),
                0 6px 20px rgba(0, 0, 0, 0.3) !important;
        }
        
        /* Icon buttons */
        button:only-child, .btn-icon {
            min-width: 40px !important;
            min-height: 40px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 
                0 0 20px rgba(59, 130, 246, 0.5),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
        }
        
        /* Disabled buttons */
        button:disabled, .btn:disabled, input[type="button"]:disabled, input[type="submit"]:disabled {
            opacity: 0.5 !important;
            cursor: not-allowed !important;
            box-shadow: none !important;
            transform: none !important;
        }
        
        /* Danger Neon Logout Button with Pulse Animation */
        .danger-neon {
            border: 2px solid #ef4444 !important;
            color: #FFFFFF !important;
            background: rgba(239, 68, 68, 0.1) !important;
            box-shadow: 
                0 0 20px rgba(239, 68, 68, 0.5),
                inset 0 0 15px rgba(239, 68, 68, 0.1) !important;
            transition: all 0.3s ease !important;
        }
        
        .danger-neon:hover {
            animation: neonPulse 1.5s ease-in-out infinite !important;
            box-shadow: 
                0 0 30px rgba(239, 68, 68, 0.8),
                0 0 50px rgba(239, 68, 68, 0.4),
                inset 0 0 20px rgba(239, 68, 68, 0.2) !important;
            transform: translateY(-2px) !important;
        }
        
        @keyframes neonPulse {
            0%, 100% { 
                box-shadow: 
                    0 0 30px rgba(239, 68, 68, 0.8),
                    0 0 50px rgba(239, 68, 68, 0.4),
                    inset 0 0 20px rgba(239, 68, 68, 0.2);
            }
            50% { 
                box-shadow: 
                    0 0 40px rgba(239, 68, 68, 1),
                    0 0 60px rgba(239, 68, 68, 0.6),
                    inset 0 0 25px rgba(239, 68, 68, 0.3);
            }
        }
        
        /* Active Sidebar Neon Light Strip */
        .nav-active {
            position: relative !important;
            background: linear-gradient(90deg, rgba(6, 182, 212, 0.2), transparent) !important;
            border-left: 3px solid #06B6D4 !important;
            box-shadow: 
                0 0 20px rgba(6, 182, 212, 0.4),
                inset 0 0 15px rgba(6, 182, 212, 0.1) !important;
        }
        
        .nav-active::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            width: 3px !important;
            height: 100% !important;
            background: linear-gradient(180deg, #06B6D4, #22D3EE) !important;
            box-shadow: 0 0 15px #06B6D4 !important;
            animation: neonStrip 2s ease-in-out infinite !important;
        }
        
        @keyframes neonStrip {
            0%, 100% { opacity: 0.8; }
            50% { opacity: 1; }
        }
        
        /* Enhanced Theme Toggle Button */
        .theme-toggle {
            position: relative !important;
            overflow: hidden !important;
            background: linear-gradient(135deg, #3b82f6, #06b6d4) !important;
            border: 2px solid rgba(255, 255, 255, 0.2) !important;
            color: #FFFFFF !important;
            box-shadow: 
                0 0 20px rgba(6, 182, 212, 0.3),
                0 4px 15px rgba(0, 0, 0, 0.3) !important;
            transition: all 0.3s ease !important;
        }
        
        .theme-toggle:hover {
            transform: translateY(-2px) !important;
            box-shadow: 
                0 0 25px rgba(6, 182, 212, 0.5),
                0 6px 20px rgba(0, 0, 0, 0.4) !important;
        }
        
        .theme-toggle::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: -100% !important;
            width: 100% !important;
            height: 100% !important;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent) !important;
            transition: left 0.5s ease !important;
        }
        
        .theme-toggle:hover::before {
            left: 100% !important;
        }
        
        /* Bright Mode Aurora Background */
        [data-theme="light"] .aurora-bg {
            background: 
                radial-gradient(circle at 20% 20%, rgba(124, 58, 237, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 80% 30%, rgba(6, 182, 212, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 30% 80%, rgba(217, 70, 239, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 70% 70%, rgba(30, 64, 175, 0.1) 0%, transparent 60%),
                linear-gradient(135deg, #f8fafc 0%, #f1f5f9 50%, #e2e8f0 100%) !important;
        }
        
        [data-theme="light"] .aurora-bg::before {
            background: 
                radial-gradient(circle at 15% 25%, rgba(124, 58, 237, 0.15) 0%, transparent 70%),
                radial-gradient(circle at 85% 35%, rgba(6, 182, 212, 0.15) 0%, transparent 70%),
                radial-gradient(circle at 25% 75%, rgba(217, 70, 239, 0.15) 0%, transparent 70%),
                radial-gradient(circle at 75% 65%, rgba(30, 64, 175, 0.15) 0%, transparent 70%) !important;
        }
        
        [data-theme="light"] .aurora-bg::after {
            background: 
                radial-gradient(circle at 25% 15%, rgba(124, 58, 237, 0.08) 0%, transparent 80%),
                radial-gradient(circle at 75% 25%, rgba(6, 182, 212, 0.08) 0%, transparent 80%),
                radial-gradient(circle at 35% 85%, rgba(217, 70, 239, 0.08) 0%, transparent 80%),
                radial-gradient(circle at 65% 75%, rgba(30, 64, 175, 0.08) 0%, transparent 80%) !important;
        }
        
        /* Bright Mode Glassmorphism */
        [data-theme="light"] .glass-card {
            background: rgba(255, 255, 255, 0.8) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 
                0 0 15px rgba(59, 130, 246, 0.2),
                0 8px 32px rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="light"] aside,
        [data-theme="light"] header {
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 
                0 0 20px rgba(59, 130, 246, 0.1),
                0 8px 32px rgba(0, 0, 0, 0.1) !important;
        }
        
        [data-theme="light"] table {
            background: rgba(255, 255, 255, 0.7) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
            box-shadow: 0 0 15px rgba(59, 130, 246, 0.1) !important;
        }
        
        [data-theme="light"] th {
            background: rgba(255, 255, 255, 0.9) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
        }
        
        [data-theme="light"] td {
            background: rgba(255, 255, 255, 0.5) !important;
            border: 1px solid rgba(59, 130, 246, 0.1) !important;
        }
        
        [data-theme="light"] input,
        [data-theme="light"] textarea,
        [data-theme="light"] select {
            background: rgba(255, 255, 255, 0.8) !important;
            color: #1e293b !important;
            border: 1px solid rgba(59, 130, 246, 0.3) !important;
        }
        
        [data-theme="light"] .modal-content {
            background: rgba(255, 255, 255, 0.95) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
        }
        
        [data-theme="light"] .dropdown-menu {
            background: rgba(255, 255, 255, 0.95) !important;
            border: 1px solid rgba(59, 130, 246, 0.2) !important;
        }
        
        /* Force light mode backgrounds */
        [data-theme="light"] body {
            background: #f8fafc !important;
        }
        
        [data-theme="light"] main {
            background: transparent !important;
        }
        
        /* Override dark mode styles in light mode */
        [data-theme="light"] * {
            background-color: transparent !important;
        }
        
        [data-theme="light"] .glass-card {
            background: rgba(255, 255, 255, 0.8) !important;
        }
        
        [data-theme="light"] aside,
        [data-theme="light"] header {
            background: rgba(255, 255, 255, 0.9) !important;
        }
        
        [data-theme="light"] table {
            background: rgba(255, 255, 255, 0.7) !important;
        }
        
        [data-theme="light"] th {
            background: rgba(255, 255, 255, 0.9) !important;
        }
        
        [data-theme="light"] td {
            background: rgba(255, 255, 255, 0.5) !important;
        }
        
        [data-theme="light"] input,
        [data-theme="light"] textarea,
        [data-theme="light"] select {
            background: rgba(255, 255, 255, 0.8) !important;
        }
        
        [data-theme="light"] .modal-content {
            background: rgba(255, 255, 255, 0.95) !important;
        }
        
        [data-theme="light"] .dropdown-menu {
            background: rgba(255, 255, 255, 0.95) !important;
        }
        
        /* Sidebar Navigation Trail */
        .nav-trail {
            position: relative;
            overflow: hidden;
        }
        
        .nav-trail::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(6, 182, 212, 0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .nav-trail:hover::before {
            left: 100%;
        }
        
        .nav-active {
            position: relative;
            background: linear-gradient(90deg, rgba(6, 182, 212, 0.1), transparent);
            border-left: 3px solid #22d3ee;
        }
        
        [data-theme="dark"] .nav-active {
            box-shadow: 0 0 20px rgba(6, 182, 212, 0.4);
        }
        
        /* Enhanced Hover Effects */
        .hover-glow:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(6, 182, 212, 0.3);
        }
        
        /* Theme Toggle Button */
        .theme-toggle {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        [data-theme="light"] .theme-toggle {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
        }
        
        .theme-toggle::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .theme-toggle:hover::before {
            left: 100%;
        }
        
        /* Table Headers */
        [data-theme="dark"] .table-header {
            background: rgba(15, 23, 42, 0.8);
            color: #f8fafc;
            border-color: rgba(6, 182, 212, 0.3);
        }
        
        [data-theme="light"] .table-header {
            background: rgba(248, 250, 252, 0.8);
            color: #1e293b;
            border-color: rgba(59, 130, 246, 0.3);
        }
        
        /* Loading Spinner */
        .loading-spinner {
            border: 3px solid rgba(6, 182, 212, 0.3);
            border-top: 3px solid #22d3ee;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .aurora-bg::before,
            .aurora-bg::after {
                filter: blur(40px);
            }
        }
        
        /* Mobile & Tablet Responsive Enhancements */
        @media (max-width: 1024px) {
            .glass-card {
                background: rgba(15, 23, 42, 0.85) !important;
                backdrop-filter: blur(15px) !important;
                -webkit-backdrop-filter: blur(15px) !important;
            }
            
            [data-theme="light"] .glass-card {
                background: rgba(255, 255, 255, 0.85) !important;
            }
        }
        
        @media (max-width: 768px) {
            .grid-cols-1.md\:grid-cols-2.lg\:grid-cols-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
            
            .grid-cols-1.md\:grid-cols-2.lg\:grid-cols-3 {
                grid-template-columns: repeat(1, minmax(0, 1fr)) !important;
            }
        }
        
        /* Tablet Optimizations */
        @media (min-width: 768px) and (max-width: 1024px) {
            .glass-card {
                padding: 1rem !important;
            }
            
            .text-2xl {
                font-size: 1.5rem !important;
            }
            
            .p-6 {
                padding: 1rem !important;
            }
            
            .space-x-3 > * + * {
                margin-left: 0.75rem !important;
            }
        }
        
        /* Touch-friendly buttons for tablets */
        @media (min-width: 768px) and (max-width: 1024px) {
            button, .btn, input[type="button"], input[type="submit"] {
                min-height: 44px !important;
                padding: 0.75rem 1rem !important;
            }
            
            .nav-link {
                padding: 0.75rem 1rem !important;
                min-height: 44px !important;
            }
        }
        
        /* Enhanced Mobile Navigation */
        @media (max-width: 768px) {
            aside {
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            
            aside.mobile-open {
                transform: translateX(0);
            }
            
            .mobile-menu-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 40;
            }
            
            .mobile-menu-overlay.active {
                display: block;
            }
        }
        
        /* Print Styles */
        @media print {
            .aurora-bg, header, aside, button, .no-print {
                display: none !important;
            }
            
            .glass-card {
                background: white !important;
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
        }
    </style>
</head>
<body class="theme-transition">
    <!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" onclick="toggleSidebar()"></div>

<!-- Aurora Background -->
    <div class="aurora-bg"></div>
    
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="loading-spinner"></div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <!-- Confirmation Modal -->
    <div id="confirmModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="glass-card rounded-lg p-6 max-w-md w-full mx-4 neon-border">
            <h3 class="text-lg font-semibold mb-4 text-primary" id="confirmTitle">Confirm Action</h3>
            <p class="text-secondary mb-6" id="confirmMessage">Are you sure you want to proceed?</p>
            <div class="flex justify-end space-x-3">
                <button onclick="closeConfirmModal()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Cancel
                </button>
                <button id="confirmButton" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition neon-pulse">
                    Confirm
                </button>
            </div>
        </div>
    </div>

    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 glass-card sidebar-transition">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <!-- Manzar Computer Logo -->
                        <img src="logo-white-01.png" alt="Manzar Computer Logo" class="w-12 h-12 rounded-lg shadow-lg object-contain">
                        <div>
                            <h1 class="text-base font-bold text-primary">Manzar Computer</h1>
                            <p class="text-xs text-secondary">POS System</p>
                        </div>
                    </div>
                    <button onclick="toggleSidebar()" class="lg:hidden text-secondary hover:text-primary">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <nav class="p-4">
                <ul class="space-y-2">
                    <li>
                        <a href="dashboard.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-tachometer-alt w-5"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="sale_clean_new.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-cash-register w-5"></i>
                            <span>Sale</span>
                        </a>
                    </li>
                    <li>
                        <a href="products.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-box w-5"></i>
                            <span>Products</span>
                        </a>
                    </li>
                    <li>
                        <a href="customers.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-users w-5"></i>
                            <span>Customers</span>
                        </a>
                    </li>
                    <li>
                        <a href="suppliers.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-truck w-5"></i>
                            <span>Suppliers</span>
                        </a>
                    </li>
                    <li>
                        <a href="invoices.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-file-invoice w-5"></i>
                            <span>Invoices</span>
                        </a>
                    </li>
                    <li>
                        <a href="stock.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-warehouse w-5"></i>
                            <span>Stock Management</span>
                        </a>
                    </li>
                    <li>
                        <a href="expenses.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-receipt w-5"></i>
                            <span>Expenses</span>
                        </a>
                    </li>
                    <li>
                        <a href="reports.php" class="nav-link nav-trail flex items-center space-x-3 text-secondary hover:text-primary p-3 rounded-lg transition hover-glow">
                            <i class="fas fa-chart-bar w-5"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-gradient-to-br from-gray-600 to-gray-700 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-white text-sm"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-primary"><?php echo $_SESSION['user_name'] ?? 'User'; ?></p>
                            <p class="text-xs text-secondary"><?php echo ucfirst($_SESSION['user_role'] ?? 'staff'); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center justify-between">
                    <!-- Danger Neon Logout Button -->
                    <a href="logout.php" class="danger-neon px-3 py-2 rounded-lg font-medium flex items-center space-x-2 hover-glow">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto">
            <!-- Top Bar -->
            <header class="glass-card shadow-sm relative">
                <div class="flex items-center justify-between h-full px-6 relative">
                    <div class="flex items-center space-x-4">
                        <!-- Manzar Computer Logo Only -->
                        <div class="flex items-center space-x-3">
                            <img src="logo-white-01.png" alt="Manzar Computer Logo" class="w-14 h-14 rounded-lg shadow-lg object-contain">
                        </div>
                        <div class="w-px h-8 bg-border"></div>
                        <h2 class="text-2xl font-semibold text-primary"><?php echo $pageTitle ?? 'Dashboard'; ?></h2>
                    </div>
                    
                    <!-- Professional Live Clock Component -->
                    <div class="clock-container">
                        <div class="clock-time" id="liveClock">00:00:00 AM</div>
                        <div class="clock-date" id="liveDate">Sunday, 22 Feb 2026</div>
                    </div>
                    
                    <!-- Enhanced Menu Toggle Button -->
                    <button onclick="toggleSidebar()" class="text-secondary hover:text-primary">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </header>

            <!-- Page Content -->
            <div class="p-4">
                <?php
                    $success = getSessionMessage('success');
                    $error = getSessionMessage('error');
                    
                    if ($success): ?>
                        <div class="glass-card rounded-lg p-4 mb-4 neon-border">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle text-green-400 mr-2"></i>
                                <span class="text-primary"><?php echo $success; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="glass-card rounded-lg p-4 mb-4 danger-neon">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-circle text-red-400 mr-2"></i>
                                <span class="text-primary"><?php echo $error; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php echo $content ?? ''; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        // Initialize theme and UI components
        document.addEventListener('DOMContentLoaded', function() {
            // Test if elements can be updated
            const testClock = document.getElementById('liveClock');
            const testDate = document.getElementById('liveDate');
            
            if (testClock && testDate) {
                testClock.textContent = 'TEST TIME';
                testDate.textContent = 'TEST DATE';
                console.log('Test update successful');
                
                // Clear test after 1 second
                setTimeout(() => {
                    updateClock();
                    setInterval(updateClock, 1000);
                }, 1000);
            } else {
                console.error('Clock elements not found');
            }
            
            // Initialize Global Numerical Input Enhancement
            initializeNumericalInputs();
            
            // Initialize anti-interruption system
            preventAutoSaveInterruption();
            
            // Monitor for dynamically added inputs
            monitorDynamicInputs();
            
            // Special handling for sale page
            forceSaleFieldsToWork();
            
            updateThemeToggleUI();
            setActiveNavigation();
            
            // Initialize sidebar state
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            const overlay = document.querySelector('.mobile-menu-overlay');
            
            // Set initial sidebar state based on screen size
            if (window.innerWidth <= 768) {
                // Mobile: sidebar is hidden by default
                sidebar.classList.remove('mobile-open');
                overlay.classList.remove('active');
                body.classList.add('sidebar-collapsed');
            } else {
                // Desktop: sidebar is visible by default
                sidebar.style.width = '256px';
                body.classList.remove('sidebar-collapsed');
            }
            
            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth <= 768) {
                    // Switch to mobile mode
                    sidebar.style.width = '';
                    sidebar.classList.remove('mobile-open');
                    overlay.classList.remove('active');
                    body.classList.add('sidebar-collapsed');
                } else {
                    // Switch to desktop mode
                    overlay.classList.remove('active');
                    if (!body.classList.contains('sidebar-collapsed')) {
                        sidebar.style.width = '256px';
                    } else {
                        sidebar.style.width = '60px';
                    }
                }
            });
            
            window.addEventListener('themeChanged', function(e) {
                updateThemeToggleUI();
                updateCharts();
            });
            
            setTimeout(() => {
                const alerts = document.querySelectorAll('.glass-card');
                alerts.forEach(alert => {
                    if (alert.textContent.includes('success') || alert.textContent.includes('error')) {
                        alert.style.transition = 'opacity 0.5s';
                        alert.style.opacity = '0';
                        setTimeout(() => alert.remove(), 500);
                    }
                });
            }, 5000);
        });
        
        // Force sale fields to work
        function forceSaleFieldsToWork() {
            const discountField = document.getElementById('discountInput');
            const paidAmountField = document.getElementById('paidAmount');
            
            if (discountField) {
                console.log('Found discount field, forcing it to work');
                discountField.removeAttribute('readonly');
                discountField.removeAttribute('disabled');
                discountField.setAttribute('step', 'any');
                discountField.style.pointerEvents = 'auto';
                discountField.style.userSelect = 'text';
                discountField.style.webkitUserSelect = 'text';
                discountField.style.mozUserSelect = 'text';
                discountField.style.msUserSelect = 'text';
                
                // Remove all event listeners by cloning
                const newDiscountField = discountField.cloneNode(true);
                discountField.parentNode.replaceChild(newDiscountField, discountField);
                
                // Add simple event listener
                newDiscountField.addEventListener('input', function() {
                    console.log('Discount input:', this.value);
                    if (typeof applyDiscount === 'function') {
                        // Call applyDiscount with a delay to avoid conflicts
                        setTimeout(() => applyDiscount(), 100);
                    }
                });
            }
            
            if (paidAmountField) {
                console.log('Found paid amount field, forcing it to work');
                paidAmountField.removeAttribute('readonly');
                paidAmountField.removeAttribute('disabled');
                paidAmountField.setAttribute('step', 'any');
                paidAmountField.style.pointerEvents = 'auto';
                paidAmountField.style.userSelect = 'text';
                paidAmountField.style.webkitUserSelect = 'text';
                paidAmountField.style.mozUserSelect = 'text';
                paidAmountField.style.msUserSelect = 'text';
                
                // Remove all event listeners by cloning
                const newPaidAmountField = paidAmountField.cloneNode(true);
                paidAmountField.parentNode.replaceChild(newPaidAmountField, paidAmountField);
                
                // Add simple event listener
                newPaidAmountField.addEventListener('input', function() {
                    console.log('Paid amount input:', this.value);
                    if (typeof calculateChange === 'function') {
                        calculateChange();
                    }
                });
            }
        }
        
        // Monitor for dynamically added inputs
        function monitorDynamicInputs() {
            // Use MutationObserver to watch for new inputs
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) { // Element node
                            // Check if the added node or its children contain numerical inputs
                            const inputs = node.querySelectorAll ? 
                                node.querySelectorAll('input[type="number"], input[type="tel"], input[type="quantity"], input[type="price"], input[type="amount"], .numeric-input') : 
                                [];
                            
                            // Check if the node itself is an input
                            if (node.matches && node.matches('input[type="number"], input[type="tel"], input[type="quantity"], input[type="price"], input[type="amount"], .numeric-input')) {
                                inputs.push(node);
                            }
                            
                            // Enhance any new inputs found
                            if (inputs.length > 0) {
                                console.log('Found dynamic inputs:', inputs.length);
                                enhanceSingleInputs(inputs);
                            }
                        }
                    });
                });
            });
            
            // Start observing the entire document
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
            
            console.log('Dynamic input monitoring started');
        }
        
        // Enhance individual inputs (for dynamic content)
        function enhanceSingleInputs(inputs) {
            inputs.forEach(input => {
                // Skip if already enhanced
                if (input.getAttribute('data-enhanced') === 'true') {
                    return;
                }
                
                // Remove restrictions
                input.removeAttribute('readonly');
                input.removeAttribute('disabled');
                input.setAttribute('step', 'any');
                
                // Add styling class
                if (!input.classList.contains('numeric-input')) {
                    input.classList.add('numeric-input');
                }
                
                // Auto-select on focus
                input.addEventListener('focus', function() {
                    this.select();
                });
                
                // Add keyboard support - allow free typing
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        handleEnterKey(this);
                        return false;
                    }
                    
                    // Allow all other keys for free typing
                    return true;
                });
                
                // Clean input on blur
                input.addEventListener('blur', function() {
                    const currentValue = this.value;
                    const cleanValue = currentValue.replace(/[^0-9.,]/g, '');
                    const parts = cleanValue.split('.');
                    const finalValue = parts[0] + (parts.length > 1 ? '.' + parts[1] : '');
                    this.value = finalValue;
                });
                
                // Allow normal paste - will be cleaned on blur
                input.addEventListener('paste', function(e) {
                    // Allow normal paste - cleaning happens on blur
                    return true;
                });
                
                // Mark as enhanced
                input.setAttribute('data-enhanced', 'true');
            });
            
            console.log('Enhanced dynamic inputs:', inputs.length);
        }
        
        // Initialize Global Numerical Input Enhancement
        function initializeNumericalInputs() {
            // Find all numerical inputs
            const numericalInputs = document.querySelectorAll(
                'input[type="number"], ' +
                'input[type="tel"], ' +
                'input[type="quantity"], ' +
                'input[type="price"], ' +
                'input[type="amount"], ' +
                '.numeric-input'
            );
            
            // Remove readonly and disabled attributes
            numericalInputs.forEach(input => {
                input.removeAttribute('readonly');
                input.removeAttribute('disabled');
                input.setAttribute('step', 'any');
                
                // Add neon aurora class if not present
                if (!input.classList.contains('numeric-input')) {
                    input.classList.add('numeric-input');
                }
                
                // Special handling for sale page fields
                if (input.id === 'discountInput' || input.id === 'paidAmount') {
                    // Remove all existing event listeners
                    const newInput = input.cloneNode(true);
                    input.parentNode.replaceChild(newInput, input);
                    input = newInput;
                    
                    // Force free typing
                    input.addEventListener('keydown', function(e) {
                        console.log('Sale field keydown:', e.key);
                        return true; // Allow all keys
                    });
                    
                    input.addEventListener('input', function(e) {
                        console.log('Sale field input:', e.target.value);
                        // Call original functions if they exist
                        if (input.id === 'paidAmount' && typeof calculateChange === 'function') {
                            calculateChange();
                        }
                    });
                    
                    input.addEventListener('paste', function(e) {
                        console.log('Sale field paste');
                        return true; // Allow paste
                    });
                    
                    console.log('Enhanced sale field:', input.id);
                } else {
                    // Standard enhancement for other fields
                    // Auto-select on focus
                    input.addEventListener('focus', function() {
                        this.select();
                        console.log('Auto-selected input:', this.name || this.id);
                    });
                    
                    // Remove auto-save interruptions - allow free typing
                    input.addEventListener('keydown', function(e) {
                        // Allow Enter key for form submission or navigation
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            handleEnterKey(this);
                            return false;
                        }
                        
                        // Allow all other keys for free typing
                        return true;
                    });
                    
                    // Clean input on blur (when user leaves the field)
                    input.addEventListener('blur', function() {
                        const currentValue = this.value;
                        const cleanValue = currentValue.replace(/[^0-9.,]/g, '');
                        
                        // Ensure only one decimal point
                        const parts = cleanValue.split('.');
                        const finalValue = parts[0] + (parts.length > 1 ? '.' + parts[1] : '');
                        
                        this.value = finalValue;
                    });
                    
                    // Allow normal paste - will be cleaned on blur
                    input.addEventListener('paste', function(e) {
                        // Allow normal paste - cleaning happens on blur
                        return true;
                    });
                }
                
                // Mark as enhanced
                input.setAttribute('data-enhanced', 'true');
            });
            
            console.log('Enhanced numerical inputs:', numericalInputs.length);
        }
        
        // Handle Enter key for form submission or navigation
        function handleEnterKey(input) {
            console.log('Enter key pressed on:', input.name || input.id);
            
            // Find the form
            const form = input.closest('form');
            if (form) {
                // Look for submit button
                const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitButton) {
                    submitButton.click();
                    return;
                }
                
                // Look for save button
                const saveButton = form.querySelector('button[type="button"], .btn-save, .btn-primary');
                if (saveButton) {
                    saveButton.click();
                    return;
                }
            }
            
            // Navigate to next input
            const allInputs = Array.from(document.querySelectorAll('input:not([disabled]), select, textarea'));
            const currentIndex = allInputs.indexOf(input);
            
            if (currentIndex < allInputs.length - 1) {
                const nextInput = allInputs[currentIndex + 1];
                nextInput.focus();
                nextInput.select();
            }
        }
        
        // Prevent auto-save scripts from interrupting typing
        function preventAutoSaveInterruption() {
            // Override any potential auto-save functions
            const originalSetTimeout = window.setTimeout;
            window.setTimeout = function(callback, delay) {
                // Don't allow auto-save during typing
                if (delay < 1000) {
                    return originalSetTimeout.call(this, callback, delay);
                }
                return originalSetTimeout.apply(this, arguments);
            };
            
            // Monitor for focus changes
            document.addEventListener('focusin', function(e) {
                if (e.target.matches('input[type="number"], .numeric-input')) {
                    // Clear any pending auto-save timers
                    const timers = window.timers || [];
                    timers.forEach(timer => clearTimeout(timer));
                    window.timers = [];
                }
            });
        }

        // Update theme toggle UI based on current theme
        function updateThemeToggleUI() {
            const theme = ThemeManager.getCurrent();
            const icon = document.getElementById('themeIcon');
            const text = document.getElementById('themeText');
            
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                text.textContent = 'Light';
            } else {
                icon.className = 'fas fa-moon';
                text.textContent = 'Dark';
            }
        }

        // Set active navigation based on current page
        function setActiveNavigation() {
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-link');
            
            navLinks.forEach(link => {
                link.classList.remove('nav-active');
                if (link.getAttribute('href') === currentPath.split('/').pop()) {
                    link.classList.add('nav-active');
                }
            });
        }

        // Update current time
        function updateTime() {
            console.log('updateTime() called');
            const now = new Date();
            const timeElement = document.getElementById('liveClock');
            const dateElement = document.getElementById('liveDate');
            
            console.log('Time element found:', !!timeElement);
            console.log('Date element found:', !!dateElement);
            
            if (timeElement) {
                // 12-hour format
                const hours = now.getHours();
                const minutes = now.getMinutes();
                const seconds = now.getSeconds();
                const ampm = hours >= 12 ? 'PM' : 'AM';
                const displayHours = hours % 12 || 12;
                
                // Format time
                const timeStr = 
                    String(displayHours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0') + ' ' + ampm;
                
                timeElement.textContent = timeStr;
                console.log('Time updated:', timeStr);
            }
            
            if (dateElement) {
                // Format date
                const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const dateStr = days[now.getDay()] + ', ' + now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
                
                dateElement.textContent = dateStr;
                console.log('Date updated:', dateStr);
            }
        }

        // Sidebar toggle with dynamic width
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            const overlay = document.querySelector('.mobile-menu-overlay');
            
            if (window.innerWidth <= 768) {
                // Mobile behavior
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('active');
            } else {
                // Desktop behavior
                if (sidebar.style.width === '60px') {
                    sidebar.style.width = '256px';
                    body.classList.remove('sidebar-collapsed');
                } else {
                    sidebar.style.width = '60px';
                    body.classList.add('sidebar-collapsed');
                }
            }
        }

        // Live Clock Update Function
        function updateClock() {
            const now = new Date();
            const hours = now.getHours();
            const minutes = now.getMinutes();
            const seconds = now.getSeconds();
            
            // 12-hour format
            const ampm = hours >= 12 ? 'PM' : 'AM';
            const displayHours = hours % 12 || 12;
            
            // Format time
            const timeStr = 
                String(displayHours).padStart(2, '0') + ':' +
                String(minutes).padStart(2, '0') + ':' +
                String(seconds).padStart(2, '0') + ' ' + ampm;
            
            // Format date
            const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const dateStr = days[now.getDay()] + ', ' + now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
            
            // Direct DOM manipulation
            const clockEl = document.getElementById('liveClock');
            const dateEl = document.getElementById('liveDate');
            
            if (clockEl) {
                clockEl.innerText = timeStr;
                clockEl.textContent = timeStr; // Try both methods
                console.log('Clock updated to:', timeStr);
            } else {
                console.error('Clock element not found');
            }
            
            if (dateEl) {
                dateEl.innerText = dateStr;
                dateEl.textContent = dateStr; // Try both methods
                console.log('Date updated to:', dateStr);
            } else {
                console.error('Date element not found');
            }
        }

        // Show loading overlay
        function showLoading() {
            document.getElementById('loadingOverlay').classList.remove('hidden');
        }

        // Hide loading overlay
        function hideLoading() {
            document.getElementById('loadingOverlay').classList.add('hidden');
        }

        // Enhanced toast notification with neon effect
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            
            const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
            const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
            
            toast.className = `glass-card ${bgColor} text-white px-4 py-3 rounded-lg shadow-lg flex items-center space-x-2 neon-border`;
            toast.innerHTML = `
                <i class="fas ${icon}"></i>
                <span>${message}</span>
            `;
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Confirmation modal
        function showConfirmModal(title, message, onConfirm) {
            document.getElementById('confirmTitle').textContent = title;
            document.getElementById('confirmMessage').textContent = message;
            document.getElementById('confirmModal').classList.remove('hidden');
            
            document.getElementById('confirmButton').onclick = function() {
                onConfirm();
                closeConfirmModal();
            };
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.add('hidden');
        }

        // Toggle notifications (placeholder for future implementation)
        function toggleNotifications() {
            showToast('Notifications coming soon!', 'info');
        }

        // Update charts for theme changes
        function updateCharts() {
            const isDarkMode = ThemeManager.getCurrent() === 'dark';
            const textColor = isDarkMode ? '#f8fafc' : '#1e293b';
            const gridColor = isDarkMode ? '#374151' : '#e5e7eb';
            
            // Update existing charts if they exist
            if (window.dailySalesChart) {
                window.dailySalesChart.options.scales.y.ticks.color = textColor;
                window.dailySalesChart.options.scales.y.grid.color = gridColor;
                window.dailySalesChart.options.scales.x.ticks.color = textColor;
                window.dailySalesChart.options.scales.x.grid.color = gridColor;
                window.dailySalesChart.update();
            }
            
            if (window.topProductsChart) {
                window.topProductsChart.options.scales.y.ticks.color = textColor;
                window.topProductsChart.options.scales.y.grid.color = gridColor;
                window.topProductsChart.options.scales.x.ticks.color = textColor;
                window.topProductsChart.options.scales.x.grid.color = gridColor;
                window.topProductsChart.update();
            }
        }

        // Global chart helper for theme-aware initialization
        window.createThemeAwareChart = function(ctx, config) {
            const isDarkMode = ThemeManager.getCurrent() === 'dark';
            const textColor = isDarkMode ? '#f8fafc' : '#1e293b';
            const gridColor = isDarkMode ? '#374151' : '#e5e7eb';
            
            const defaultOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: textColor
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: {
                            color: textColor
                        },
                        grid: {
                            color: gridColor
                        }
                    },
                    x: {
                        ticks: {
                            color: textColor
                        },
                        grid: {
                            color: gridColor
                        }
                    }
                }
            };
            
            const mergedConfig = {
                ...config,
                options: {
                    ...defaultOptions,
                    ...config.options,
                    scales: {
                        ...defaultOptions.scales,
                        ...config.options?.scales
                    }
                }
            };
            
            return new Chart(ctx, mergedConfig);
        };
    </script>
</body>
</html>
