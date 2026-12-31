# Deploy and Host Castopod on Railway

[![Deploy on Railway](https://railway.com/button.svg)](https://railway.com/deploy/castopod-server?referralCode=sLjDXb&utm_medium=integration&utm_source=button&utm_campaign=castopod-server)

[Castopod](https://github.com/ad-aures/castopod) is an open-source podcast hosting platform. You upload episodes, and it publishes an RSS feed for Apple Podcasts, Spotify and every other podcast app, a website for the show, an embeddable player and statistics about your listeners. Listeners can also follow the show and comment on episodes from Mastodon and the rest of the Fediverse. This template runs Castopod 1.15.8 from the pinned official image, with the owner's account ready to use.

## About Hosting Castopod

- **Closed to strangers from the start.** The owner's account is created before the site opens, and Castopod's web installer is removed.
- **Three services, wired together.** Castopod, MariaDB for shows and statistics, and Redis for cached pages. MariaDB and Redis stay on the private network.
- **Episodes are kept.** Audio, covers and transcripts are stored on a volume, or in a public S3 bucket if you set one, so they survive redeploys.
- **Listeners are counted correctly.** Castopod gets each visitor's own address from Railway's proxy, for the statistics by country and the list of sign-ins. The addresses are not written to the deploy logs.
- **A clear page instead of a crash loop.** If a variable is wrong or the database can't be reached, the site says what to fix and leaves your data alone.

## Common Use Cases

- Hosting a podcast on your own domain, with a feed you control
- Several shows of a network, school or radio station in one place
- Premium episodes for subscribers, and podcasts connected to the Fediverse

## Dependencies for Castopod Hosting

- MariaDB 11.4 and Redis 8, both included

### Deployment Dependencies

- [Castopod source on GitHub](https://github.com/ad-aures/castopod)
- [Castopod documentation](https://docs.castopod.org)
- [Template source on GitHub](https://github.com/two-workspaces/castopod-server)

### Implementation Details

**Sign in.** Set `ADMIN_EMAIL` to your address when you deploy. When the first deploy has finished, open `/cp-admin` on the Castopod service's domain and sign in with that address and `ADMIN_PASSWORD` from the service's **Variables** tab. If you forget the password later, put a new one in `ADMIN_PASSWORD` and redeploy.

**Publish a show.** Create a podcast with a square cover of at least 1400 × 1400 pixels, add an episode with an MP3 or M4A file, and publish both. The feed is at `/@your-show/feed.xml`. An existing podcast can be imported from its feed.

**Custom domain.** The address is part of the feed and of every episode's link, so choose it before you submit the show to directories: add the domain to the Castopod service in Railway, set `CP_BASEURL` to `https://your-domain`, and redeploy.

**Email.** Fill in the `CP_EMAIL_*` variables for sign-in links and invitations. Railway allows outbound SMTP on the Pro plan only.

**S3 storage.** Set `CP_MEDIA_FILE_MANAGER` to `s3`, fill in the `CP_MEDIA_S3_*` variables and set `CP_MEDIA_BASEURL` to the bucket's public address, all before the first upload. Listeners load the files straight from the bucket, so it must be publicly readable, such as one on Cloudflare R2 or Amazon S3. Railway's own buckets are private and don't work for this. Files already on the volume are not moved.

**Memory and cost.** In our tests Castopod used about 120 MB and the three services together about 0.3 GB, roughly $3 a month at Railway's price of $10 per GB, plus storage, traffic and a little CPU. It also fits plans with 0.5 GB per service.

**Backups.** Shows and statistics are in MariaDB, media files on the Castopod volume. Turn on Railway's volume backups for both, and keep a copy of `CP_ANALYTICS_SALT`.

Notes and limits:

- Uploads can be up to 512 MB. `PHP_UPLOAD_MAX_FILE_SIZE` and `PHP_POST_MAX_SIZE` change that.
- Video clips need 1 GB of memory. On a smaller service a clip fails at once and its page says why; everything else works.
- Castopod 1.15.8 does not manage to write the title and cover into the audio files themselves, and logs that it failed. Podcast apps read both from the feed.
- This template is independent of the Castopod project. Castopod is licensed under AGPL-3.0, and this template's wrapper files under MIT.

## Why Deploy Castopod on Railway?

Railway is a singular platform to deploy your infrastructure stack. Railway will host your infrastructure so you don't have to deal with configuration, while allowing you to vertically and horizontally scale it.

By deploying Castopod on Railway, you are one step closer to supporting a complete full-stack application with minimal burden. Host your servers, databases, AI agents, and more on Railway.
