# ========== Stage 1: Dependencies ==========
FROM node:20-alpine AS deps
WORKDIR /app
RUN apk add --no-cache npm
COPY package*.json ./
RUN npm install

# ========== Stage 2: Builder ==========
FROM node:20-alpine AS builder
WORKDIR /app
RUN apk add --no-cache npm
COPY --from=deps /app/node_modules ./node_modules
COPY . .

ENV NITRO_PRESET=node
RUN npm run build
# Сохраняем node в известное место для копирования в runner
RUN cp "$(command -v node)" /app/node-bin

# ========== Stage 3: Production runner ==========
FROM node:20-alpine AS runner
WORKDIR /app

ENV NODE_ENV=production
ENV HOST=0.0.0.0
ENV PORT=3000

# Копируем node из builder (путь в образе может быть разным: /usr/bin/node, /usr/local/bin/node)
COPY --from=builder /app/node-bin /usr/local/bin/node
RUN chmod +x /usr/local/bin/node
COPY --from=builder /app/.output ./.output

EXPOSE 3000
ENTRYPOINT []
CMD ["/usr/local/bin/node", ".output/server/index.mjs"]
