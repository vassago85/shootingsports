package com.shootingsports.android

import android.app.Application
import coil3.ImageLoader
import coil3.PlatformContext
import coil3.SingletonImageLoader
import coil3.disk.DiskCache
import coil3.disk.directory
import coil3.network.okhttp.OkHttpNetworkFetcherFactory
import coil3.request.crossfade
import com.shootingsports.android.data.ServiceLocator

/**
 * Application root. Wires the manual service locator, configures the
 * Coil image loader to re-use our OkHttp client (one shared socket pool
 * for API and image traffic), and turns on crossfade for a gentler
 * image load than the default "snap in" behaviour.
 *
 * RevenueCat init is deliberately absent: the app reads the kill
 * switch from `/mobile/bootstrap` before configuring Purchases so an
 * ops-level IAP kill can take effect on next launch.
 */
class ShootingSportsApp : Application(), SingletonImageLoader.Factory {

    override fun onCreate() {
        super.onCreate()
        ServiceLocator.initialise(this)
    }

    override fun newImageLoader(context: PlatformContext): ImageLoader {
        return ImageLoader.Builder(context)
            .components {
                add(OkHttpNetworkFetcherFactory())
            }
            .diskCache(
                DiskCache.Builder()
                    .directory(cacheDir.resolve("coil_image_cache"))
                    .maxSizeBytes(64L * 1024 * 1024)
                    .build()
            )
            .crossfade(true)
            .build()
    }
}
