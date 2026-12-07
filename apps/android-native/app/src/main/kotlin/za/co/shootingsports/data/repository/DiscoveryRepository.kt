package za.co.shootingsports.data.repository

import za.co.shootingsports.data.api.ShootingSportsApi
import za.co.shootingsports.data.dto.DisciplineDto
import za.co.shootingsports.data.dto.MapPayloadDto
import za.co.shootingsports.data.dto.OrganisationDetailDto
import za.co.shootingsports.data.dto.OrganisationDto
import za.co.shootingsports.data.dto.ProviderDetailDto
import za.co.shootingsports.data.dto.ProviderDto
import za.co.shootingsports.data.dto.VenueDetailDto
import za.co.shootingsports.data.dto.VenueDto

/**
 * Discovery endpoints (clubs/ranges/shops/disciplines/map). All
 * public — no bearer required.
 */
class DiscoveryRepository(private val api: ShootingSportsApi) {
    suspend fun organisations(
        province: String? = null,
        query: String? = null,
        visitorsOnly: Boolean = false,
        type: String? = null
    ): List<OrganisationDto> = runApi("/organisations") {
        api.listOrganisations(
            province = province,
            query = query,
            visitors = if (visitorsOnly) 1 else null,
            type = type
        ).data
    }

    suspend fun venues(province: String? = null, query: String? = null): List<VenueDto> =
        runApi("/venues") { api.listVenues(province, query).data }

    suspend fun providers(
        province: String? = null,
        category: String? = null,
        query: String? = null
    ): List<ProviderDto> = runApi("/providers") {
        api.listProviders(province, category, query).data
    }

    suspend fun disciplines(): List<DisciplineDto> =
        runApi("/disciplines") { api.listDisciplines().data }

    suspend fun map(): MapPayloadDto = runApi("/map") { api.fetchMap() }

    // ------------- Detail (one row, for the native detail screens) ----

    suspend fun organisation(slug: String): OrganisationDetailDto =
        runApi("/organisations/$slug") { api.fetchOrganisation(slug).data }

    suspend fun venue(slug: String): VenueDetailDto =
        runApi("/venues/$slug") { api.fetchVenue(slug).data }

    suspend fun provider(slug: String): ProviderDetailDto =
        runApi("/providers/$slug") { api.fetchProvider(slug).data }
}
