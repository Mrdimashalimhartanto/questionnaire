// release.config.cjs
module.exports = {
    // URL repo di GitHub (ganti kalau beda)
    repositoryUrl: "https://github.com/samidhalim/backend-facinsurance.git",

    // Branch yang boleh rilis
    branches: ["main", "dev"],

    // Format tag versi
    tagFormat: "v${version}",

    plugins: [
        "@semantic-release/commit-analyzer",
        "@semantic-release/release-notes-generator",
        [
            "@semantic-release/changelog",
            {
                changelogFile: "CHANGELOG.md",
            },
        ],
        [
            "@semantic-release/git",
            {
                assets: ["CHANGELOG.md", "composer.json"],
                message:
                    "chore(release): ${nextRelease.version} [skip ci]\n\n${nextRelease.notes}",
            },
        ],
        // Plugin yang bikin GitHub Release + attach changelog
        [
            "@semantic-release/github",
            {
                assets: [],
            },
        ],
    ],
};
