import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    host: true, // Listen on all local IPs
    strictPort: false,
    cors: true,
    proxy: {
      '/api': {
        target: 'https://amajuns.lndo.site',
        changeOrigin: true,
        secure: false,
      },
    },
    hmr: {
      clientPort: 5173,
      host: 'node.amajuns.lndo.site',
    },
  },
})
