# Nibas local handoff

- This is a self-hosted, single-store Laravel e-commerce project for Bangladesh, not a SaaS product.
- This archive is the current source snapshot including storefront, dashboard source/export, backend work and responsive fixes. It excludes `.env`, database data, dependencies and SSH private keys.
- Live Hostinger connection details supplied by the owner: `u449540642@145.79.210.149`, SSH port `65002`. The owner has enabled SSH in hPanel.
- The Cloud environment could not complete SSH or FTP transport. For local work, generate a new SSH key on the local computer and add its public key to Hostinger hPanel; the public key previously added there belongs to the Cloud environment.
- No code has been deployed to Hostinger yet. Inspect the live site and back up its files/database before any production change. Configure production `.env`, install dependencies, migrate and verify routes after deployment.
