/// <reference types="node" />

import { sveltekit } from '@sveltejs/kit/vite';
import { SvelteKitPWA } from '@vite-pwa/sveltekit';
import { defineConfig } from 'vite';

export default defineConfig({
	plugins: [
		sveltekit(),
		SvelteKitPWA({
			kit: {
				adapterFallback: 'index.html'
			},
			registerType: 'autoUpdate',
			includeAssets: ['icons/pwa-192.png', 'icons/pwa-512.png', 'icons/*.svg', 'robots.txt'],
			manifest: {
				id: '/',
				name: 'Чат',
				short_name: 'Чат',
				description: 'Мессенджер: вход, контакты, личные переписки',
				theme_color: '#1b3a2f',
				background_color: '#0f1f1a',
				display: 'standalone',
				display_override: ['standalone', 'minimal-ui', 'browser'],
				orientation: 'any',
				scope: '/',
				start_url: '/',
				categories: ['social', 'communication'],
				lang: 'ru',
				dir: 'ltr',
				icons: [
					{
						src: '/icons/pwa-192.png',
						sizes: '192x192',
						type: 'image/png',
						purpose: 'any'
					},
					{
						src: '/icons/pwa-512.png',
						sizes: '512x512',
						type: 'image/png',
						purpose: 'any'
					},
					{
						src: '/icons/pwa-192.png',
						sizes: '192x192',
						type: 'image/png',
						purpose: 'maskable'
					},
					{
						src: '/icons/pwa-512.png',
						sizes: '512x512',
						type: 'image/png',
						purpose: 'maskable'
					}
				]
			},
			workbox: {
				globPatterns: ['client/**/*.{js,css,ico,png,svg,webp,woff2}'],
				navigateFallback: '/',
				navigateFallbackDenylist: [/^\/api\//],
				runtimeCaching: [
					{
						urlPattern: ({ url }) => url.pathname.startsWith('/api'),
						handler: 'NetworkOnly'
					}
				]
			},
			devOptions: {
				/** `VITE_PWA_DEV=true npm run dev` — отладка SW и манифеста локально */
				enabled: process.env.VITE_PWA_DEV === 'true',
				suppressWarnings: true
			}
		})
	],
	server: {
		host: true,
		port: 3000,
		watch: { usePolling: process.env.CHOKIDAR_USEPOLLING === 'true' },
		allowedHosts: ['tiwn.ru', 'www.tiwn.ru', '.tiwn.ru'],
		proxy: {
			'/api': { target: 'http://nginx:80', changeOrigin: true }
		}
	}
});
