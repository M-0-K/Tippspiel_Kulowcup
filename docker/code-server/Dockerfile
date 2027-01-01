# VS Code im Browser für Hotfixes, mit PHP für die Syntaxprüfung und "php tests/run.php"
FROM codercom/code-server:4.151.0-trixie

USER root
RUN apt-get update \
    && apt-get install -y --no-install-recommends php-cli php-sqlite3 \
    && rm -rf /var/lib/apt/lists/*

# Erweiterungen gehören ins Image, damit sie auch ohne Internet da sind. Quelle: open-vsx.org
RUN mkdir -p /opt/extensions \
    && for name in \
        bmewburn.vscode-intelephense-client \
        mhutchie.git-graph \
        eamodio.gitlens \
        esbenp.prettier-vscode \
        redhat.vscode-yaml \
        yzhang.markdown-all-in-one \
        myriad-dreamin.tinymist; \
      do code-server --extensions-dir /opt/extensions --install-extension "$name" || exit 1; done \
    && chown -R 1000:1000 /opt/extensions

COPY einstellungen.json /etc/code-server/User/settings.json

USER 1000
ENTRYPOINT ["sh", "-c", "mkdir -p ~/.local/share/code-server/User && cp -n /etc/code-server/User/settings.json ~/.local/share/code-server/User/; exec code-server --bind-addr 0.0.0.0:8080 --auth password --extensions-dir /opt/extensions --disable-telemetry --disable-update-check /projekt"]
