FROM node:20-alpine

WORKDIR /opt/runner

RUN npm init -y \
    && npm install vitest@^4 \
    && npm cache clean --force

COPY deploy/task-test-runner/vitest-isolated.config.mjs /opt/runner/vitest-isolated.config.mjs

ENV NODE_PATH=/opt/runner/node_modules
ENV PATH=/opt/runner/node_modules/.bin:${PATH}

WORKDIR /work

ENTRYPOINT ["vitest"]
CMD ["run"]