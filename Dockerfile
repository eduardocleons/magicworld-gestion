# Imagen para publicar el prototipo en Render
FROM php:8.3-cli
WORKDIR /app
COPY . .
RUN mkdir -p data public/uploads && chmod -R 777 data public/uploads
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} -t public"]
