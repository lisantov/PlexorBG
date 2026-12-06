FROM laravel-inertia-app

ARG DOCKER_VERSION=27.4.0
ARG TARGETARCH=amd64

# Только CLI: daemon на хосте, общение через /var/run/docker.sock.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl \
    && rm -rf /var/lib/apt/lists/* \
    && case "${TARGETARCH}" in \
        arm64) docker_arch=aarch64 ;; \
        amd64) docker_arch=x86_64 ;; \
        *) docker_arch=x86_64 ;; \
    esac \
    && curl -fsSL "https://download.docker.com/linux/static/stable/${docker_arch}/docker-${DOCKER_VERSION}.tgz" \
    | tar xz -C /tmp \
    && mv /tmp/docker/docker /usr/local/bin/docker \
    && chmod +x /usr/local/bin/docker \
    && docker --version

COPY deploy/queue/docker-entrypoint.sh /usr/local/bin/queue-entrypoint.sh
RUN chmod +x /usr/local/bin/queue-entrypoint.sh

ENTRYPOINT ["queue-entrypoint.sh"]