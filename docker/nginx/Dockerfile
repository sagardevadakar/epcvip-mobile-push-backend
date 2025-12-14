FROM nginx:latest

# Remove default config file
RUN rm /etc/nginx/conf.d/default.conf

# Copy your Symfony site config
COPY site.conf /etc/nginx/conf.d/default.conf

# Expose port 80
EXPOSE 80