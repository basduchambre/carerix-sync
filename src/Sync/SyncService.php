<?php

namespace Pluck\CarerixSync\Sync;

use Pluck\CarerixSync\Api\Client;
use Pluck\CarerixSync\Admin\Settings;

class SyncService {
    private Client $apiClient;
    private Settings $settings;

    public function __construct(Settings $settings) {
        $this->settings = $settings;
        $this->apiClient = new Client($settings);
    }

    /**
     * Fetch vacancies from Carerix API with pagination support
     *
     * @param int $page Page number to fetch (1-based)
     * @param int $pageSize Number of items per page (default 20, max 100 per Carerix API)
     * @return array Array with 'success', 'data', and 'raw_response' keys
     */
    public function fetchVacancies(int $page = 1, int $pageSize = 20): array {
        try {
            // GraphQL query to fetch vacancies (publications) with pagination
            // Using pageable argument for pagination and qualifier to filter active publications
            $query = <<<'GRAPHQL'
query($pageable: Pageable, $qualifier: String) {
  crPublicationPage(pageable: $pageable, qualifier: $qualifier) {
    items {
      publicationID
      publicationStart
      publicationEnd
      modificationDate
      creationDate
      toEmployment {
        label
      }
      toRegion {
        label
      }
      workLocation
      toCompany {
        name
      }
      toVacancy {
        jobTitle
        minSalary
        maxSalary
        hoursPerWeek
        fte
        notes
        vacancyInformation
        additionalInformation
        requirements
        introInformation
        offerInformation
        companyInformation
        _id
        toContact {
          firstName
          lastName
          emailAddress
          phoneNumber
        }
      }
    }
    totalPages
  }
}
GRAPHQL;

            // Try pageable as object with page and size
            // Note: page might be 0-based or 1-based, we'll try 0-based first
            $pageable = [
                'page' => $page - 1, // Try 0-based indexing
                'size' => min($pageSize, 100), // Carerix API limit is 100 per request
            ];
            
            // Build qualifier to filter only active publications
            // Active = publicationStart <= now AND (publicationEnd > now OR publicationEnd is null)
            $now = new \DateTime();
            $nowFormatted = $now->format('Y-m-d H:i:s');
            
            // Use NSCalendarDate format as required by Carerix API
            $qualifier = "publicationStart <= (NSCalendarDate) '{$nowFormatted}' AND (publicationEnd > (NSCalendarDate) '{$nowFormatted}' OR publicationEnd = nil)";
            
            $variables = [
                'pageable' => $pageable,
                'qualifier' => $qualifier,
            ];

            $response = $this->apiClient->query($query, $variables);
            
            // Get the raw response for debugging (only for first page to avoid huge responses)
            $rawResponse = null;
            if ($page === 1) {
                $rawResponse = json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $vacancies = [];
            if (isset($response['data']['crPublicationPage']['items'])) {
                $vacancies = $response['data']['crPublicationPage']['items'];
            }

            return [
                'success' => true,
                'vacancies' => $vacancies,
                'total_count' => count($vacancies),
                'current_page' => $page,
                'total_pages' => $response['data']['crPublicationPage']['totalPages'] ?? 1,
                'has_more' => $page < ($response['data']['crPublicationPage']['totalPages'] ?? 1),
                'raw_response' => $rawResponse,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'vacancies' => [],
                'current_page' => $page,
                'raw_response' => null,
            ];
        }
    }

    /**
     * Fetch minimal vacancy data (publicationID and publicationEnd) to identify active vacancies
     *
     * @param int $pageSize Number of items per page (default 100, max allowed by API)
     * @return array Array with 'success', 'publications' (with publicationID and publicationEnd), and 'total_pages' keys
     */
    public function fetchMinimalVacancyData(int $pageSize = 100): array {
        // Use maximum page size to minimize number of requests
        $pageSize = min($pageSize, 100); // API limit is 100
        try {
            set_time_limit(300); // 5 minutes
            
            // Lightweight query to get only publicationID and publicationEnd
            // Using qualifier to filter active publications
            $query = <<<'GRAPHQL'
query($pageable: Pageable, $qualifier: String) {
  crPublicationPage(pageable: $pageable, qualifier: $qualifier) {
    items {
      publicationID
      publicationEnd
    }
    totalPages
  }
}
GRAPHQL;

            $allPublications = [];
            $totalPages = 1;
            
            // Fetch first page to get total pages (using max page size)
            $pageable = [
                'page' => 0, // 0-based indexing
                'size' => $pageSize, // Already capped at 100 above
            ];
            
            // Build qualifier to filter only active publications
            $now = new \DateTime();
            $nowFormatted = $now->format('Y-m-d H:i:s');
            $qualifier = "publicationStart <= (NSCalendarDate) '{$nowFormatted}' AND (publicationEnd > (NSCalendarDate) '{$nowFormatted}' OR publicationEnd = nil)";
            
            $response = $this->apiClient->query($query, [
                'pageable' => $pageable,
                'qualifier' => $qualifier,
            ]);
            
            if (isset($response['data']['crPublicationPage']['items'])) {
                $allPublications = $response['data']['crPublicationPage']['items'];
            }
            
            $totalPages = $response['data']['crPublicationPage']['totalPages'] ?? 1;
            
            // Fetch remaining pages
            if ($totalPages > 1) {
                // Reuse qualifier for all pages
                $now = new \DateTime();
                $nowFormatted = $now->format('Y-m-d H:i:s');
                $qualifier = "publicationStart <= (NSCalendarDate) '{$nowFormatted}' AND (publicationEnd > (NSCalendarDate) '{$nowFormatted}' OR publicationEnd = nil)";
                
                for ($page = 2; $page <= $totalPages; $page++) {
                    $pageable = [
                        'page' => $page - 1,
                        'size' => $pageSize, // Already capped at 100 above
                    ];
                    
                    $pageResponse = $this->apiClient->query($query, [
                        'pageable' => $pageable,
                        'qualifier' => $qualifier,
                    ]);
                    
                    if (isset($pageResponse['data']['crPublicationPage']['items'])) {
                        $allPublications = array_merge($allPublications, $pageResponse['data']['crPublicationPage']['items']);
                    }
                    
                    // Small delay to respect rate limits
                    if ($page < $totalPages) {
                        usleep(100000); // 100ms delay
                    }
                }
            }
            
            return [
                'success' => true,
                'publications' => $allPublications,
                'total_pages' => $totalPages,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'publications' => [],
            ];
        }
    }

    /**
     * Fetch active vacancies (where publicationEnd is in the future)
     * Now uses API-level filtering via qualifier parameter for better performance
     *
     * @param int $pageSize Number of items per page (default 100, max allowed by API)
     * @param callable|null $progressCallback Optional callback function(step, message) for progress updates
     * @return array Array with 'success', 'vacancies', 'total_count', and 'raw_response' keys
     */
    public function fetchActiveVacancies(int $pageSize = 100, ?callable $progressCallback = null): array {
        try {
            set_time_limit(300); // 5 minutes
            
            if ($progressCallback) {
                $progressCallback('fetching', 'Fetching active vacancies (filtered by API)...');
            }
            
            // Now the API filters at the server level, so we just fetch all pages
            // This is much more efficient than fetching all and filtering client-side
            $firstPage = $this->fetchVacancies(1, $pageSize);
            
            if (!$firstPage['success']) {
                return $firstPage;
            }
            
            $allVacancies = $firstPage['vacancies'];
            $totalPages = $firstPage['total_pages'] ?? 1;
            
            // Fetch remaining pages
            if ($totalPages > 1) {
                for ($page = 2; $page <= $totalPages; $page++) {
                    $pageResult = $this->fetchVacancies($page, $pageSize);
                    
                    if ($pageResult['success']) {
                        $allVacancies = array_merge($allVacancies, $pageResult['vacancies']);
                        
                        if ($progressCallback) {
                            $progressCallback('fetching', sprintf('Fetched page %d/%d. Active vacancies so far: %d', $page, $totalPages, count($allVacancies)));
                        }
                    } else {
                        error_log('Carerix Sync: Failed to fetch page ' . $page . ': ' . $pageResult['message']);
                    }
                    
                    if ($page < $totalPages) {
                        usleep(100000); // 100ms delay
                    }
                }
            }
            
            return [
                'success' => true,
                'vacancies' => $allVacancies,
                'total_count' => count($allVacancies),
                'total_pages' => $totalPages,
                'raw_response' => $firstPage['raw_response'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'vacancies' => [],
            ];
        }
    }

    /**
     * Filter vacancies to only include those with active publicationIDs
     *
     * @param array $vacancies Array of vacancy data
     * @param array $activePublicationIDs Array of active publication IDs
     * @return array Filtered vacancies
     */
    private function filterActiveVacancies(array $vacancies, array $activePublicationIDs): array {
        $activePublicationIDsSet = array_flip($activePublicationIDs); // Use flip for faster lookup
        
        return array_filter($vacancies, function($vacancy) use ($activePublicationIDsSet) {
            return isset($vacancy['publicationID']) && isset($activePublicationIDsSet[$vacancy['publicationID']]);
        });
    }

    /**
     * Fetch all vacancies from Carerix API by paginating through all pages
     *
     * @param int $pageSize Number of items per page (default 100, max allowed by API)
     * @param callable|null $progressCallback Optional callback function(page, totalPages, currentCount) for progress updates
     * @return array Array with 'success', 'vacancies', 'total_count', and 'raw_response' keys
     */
    public function fetchAllVacancies(int $pageSize = 100, ?callable $progressCallback = null): array {
        try {
            // Increase execution time for this operation
            set_time_limit(300); // 5 minutes
            
            // First, fetch page 1 with maximum page size to get total pages
            $firstPage = $this->fetchVacancies(1, $pageSize);
            
            if (!$firstPage['success']) {
                return $firstPage;
            }

            $allVacancies = $firstPage['vacancies'];
            $totalPages = $firstPage['total_pages'] ?? 1;
            
            if ($progressCallback) {
                $progressCallback(1, $totalPages, count($allVacancies));
            }

            // If there are more pages, fetch them sequentially
            // Using max page size (100) reduces number of requests significantly
            if ($totalPages > 1) {
                for ($page = 2; $page <= $totalPages; $page++) {
                    $pageResult = $this->fetchVacancies($page, $pageSize);
                    
                    if ($pageResult['success']) {
                        $allVacancies = array_merge($allVacancies, $pageResult['vacancies']);
                        
                        if ($progressCallback) {
                            $progressCallback($page, $totalPages, count($allVacancies));
                        }
                    } else {
                        // Log error but continue with other pages
                        error_log('Carerix Sync: Failed to fetch page ' . $page . ': ' . $pageResult['message']);
                    }
                    
                    // Small delay between requests to avoid rate limiting (10 requests per second limit)
                    // 100ms delay = 10 requests per second (at the limit, but safe)
                    if ($page < $totalPages) {
                        usleep(100000); // 100ms delay
                    }
                }
            }

            return [
                'success' => true,
                'vacancies' => $allVacancies,
                'total_count' => count($allVacancies),
                'total_pages' => $totalPages,
                'raw_response' => $firstPage['raw_response'], // Only include first page response
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'vacancies' => [],
                'raw_response' => null,
            ];
        }
    }

    /**
     * Create WordPress posts from vacancies
     * Processes posts in batches to avoid CPU overload
     *
     * @param array $vacancies Array of vacancy data
     * @param int $batchSize Number of posts to create per batch (default 50)
     * @return array Result with created posts count and details
     */
    public function createPosts(array $vacancies, int $batchSize = 50): array {
        $created = 0;
        $skipped = 0;
        $errors = [];
        
        // Process vacancies in batches to avoid CPU overload
        $totalVacancies = count($vacancies);
        $batches = array_chunk($vacancies, $batchSize);
        $totalBatches = count($batches);
        
        foreach ($batches as $batchIndex => $batch) {
            foreach ($batch as $vacancy) {
                try {
                // Check if post already exists by publicationID
                $existing_posts = get_posts([
                    'post_type' => 'vacancy',
                    'meta_query' => [
                        [
                            'key' => '_carerix_publication_id',
                            'value' => $vacancy['publicationID'] ?? '',
                            'compare' => '=',
                        ],
                    ],
                    'posts_per_page' => 1,
                    'post_status' => 'any',
                ]);

                if (!empty($existing_posts)) {
                    $skipped++;
                    continue;
                }

                // Get title from toVacancy relationship, fallback to constructed title
                $post_title = null;
                if (isset($vacancy['toVacancy']['jobTitle']) && !empty($vacancy['toVacancy']['jobTitle'])) {
                    $post_title = $vacancy['toVacancy']['jobTitle'];
                } else {
                    // Fallback: construct title from available fields
                    $title_parts = [];
                    if (isset($vacancy['toCompany']['name'])) {
                        $title_parts[] = $vacancy['toCompany']['name'];
                    }
                    if (isset($vacancy['workLocation'])) {
                        $title_parts[] = $vacancy['workLocation'];
                    }
                    $post_title = !empty($title_parts) 
                        ? implode(' - ', $title_parts) 
                        : sprintf(__('Vacancy #%s', 'carerix-sync'), $vacancy['publicationID'] ?? 'Unknown');
                }

                // Get description from toVacancy - prioritize vacancyInformation (most likely to contain HTML job description)
                $post_content = '';
                if (isset($vacancy['toVacancy']['vacancyInformation']) && !empty($vacancy['toVacancy']['vacancyInformation'])) {
                    $post_content = $vacancy['toVacancy']['vacancyInformation'];
                } elseif (isset($vacancy['toVacancy']['additionalInformation']) && !empty($vacancy['toVacancy']['additionalInformation'])) {
                    $post_content = $vacancy['toVacancy']['additionalInformation'];
                } elseif (isset($vacancy['toVacancy']['introInformation']) && !empty($vacancy['toVacancy']['introInformation'])) {
                    $post_content = $vacancy['toVacancy']['introInformation'];
                } elseif (isset($vacancy['toVacancy']['offerInformation']) && !empty($vacancy['toVacancy']['offerInformation'])) {
                    $post_content = $vacancy['toVacancy']['offerInformation'];
                } elseif (isset($vacancy['toVacancy']['notes']) && !empty($vacancy['toVacancy']['notes'])) {
                    $post_content = $vacancy['toVacancy']['notes'];
                }

                // Create the post
                $post_data = [
                    'post_title' => $post_title,
                    'post_content' => $post_content,
                    'post_type' => 'vacancy',
                    'post_status' => 'draft', // Create as draft initially
                ];

                $post_id = wp_insert_post($post_data, true);

                if (is_wp_error($post_id)) {
                    $errors[] = sprintf(
                        __('Failed to create post for "%s": %s', 'carerix-sync'),
                        $post_title,
                        $post_id->get_error_message()
                    );
                    continue;
                }

                // Store the Carerix publication ID as meta
                if (isset($vacancy['publicationID'])) {
                    update_post_meta($post_id, '_carerix_publication_id', $vacancy['publicationID']);
                }

                // Store other metadata for future use
                if (isset($vacancy['publicationStart'])) {
                    update_post_meta($post_id, '_carerix_publication_start', $vacancy['publicationStart']);
                }
                if (isset($vacancy['publicationEnd'])) {
                    update_post_meta($post_id, '_carerix_publication_end', $vacancy['publicationEnd']);
                }
                if (isset($vacancy['modificationDate'])) {
                    update_post_meta($post_id, '_carerix_modification_date', $vacancy['modificationDate']);
                }
                if (isset($vacancy['creationDate'])) {
                    update_post_meta($post_id, '_carerix_creation_date', $vacancy['creationDate']);
                }
                if (isset($vacancy['toEmployment']['label'])) {
                    update_post_meta($post_id, '_carerix_employment', $vacancy['toEmployment']['label']);
                }
                if (isset($vacancy['toRegion']['label'])) {
                    update_post_meta($post_id, '_carerix_region', $vacancy['toRegion']['label']);
                }
                if (isset($vacancy['workLocation'])) {
                    update_post_meta($post_id, '_carerix_work_location', $vacancy['workLocation']);
                }
                if (isset($vacancy['toCompany']['name'])) {
                    update_post_meta($post_id, '_carerix_company', $vacancy['toCompany']['name']);
                }
                // Store vacancy details
                if (isset($vacancy['toVacancy']['jobTitle'])) {
                    update_post_meta($post_id, '_carerix_vacancy_title', $vacancy['toVacancy']['jobTitle']);
                }
                // Store all description fields for reference
                if (isset($vacancy['toVacancy']['vacancyInformation'])) {
                    update_post_meta($post_id, '_carerix_vacancy_information', $vacancy['toVacancy']['vacancyInformation']);
                }
                if (isset($vacancy['toVacancy']['additionalInformation'])) {
                    update_post_meta($post_id, '_carerix_additional_information', $vacancy['toVacancy']['additionalInformation']);
                }
                if (isset($vacancy['toVacancy']['requirements'])) {
                    update_post_meta($post_id, '_carerix_requirements', $vacancy['toVacancy']['requirements']);
                }
                if (isset($vacancy['toVacancy']['introInformation'])) {
                    update_post_meta($post_id, '_carerix_intro_information', $vacancy['toVacancy']['introInformation']);
                }
                if (isset($vacancy['toVacancy']['offerInformation'])) {
                    update_post_meta($post_id, '_carerix_offer_information', $vacancy['toVacancy']['offerInformation']);
                }
                if (isset($vacancy['toVacancy']['companyInformation'])) {
                    update_post_meta($post_id, '_carerix_company_information', $vacancy['toVacancy']['companyInformation']);
                }
                if (isset($vacancy['toVacancy']['hoursPerWeek'])) {
                    update_post_meta($post_id, '_carerix_hours_per_week', $vacancy['toVacancy']['hoursPerWeek']);
                }
                if (isset($vacancy['toVacancy']['fte'])) {
                    update_post_meta($post_id, '_carerix_fte', $vacancy['toVacancy']['fte']);
                }
                if (isset($vacancy['toVacancy']['minSalary'])) {
                    update_post_meta($post_id, '_carerix_min_salary', $vacancy['toVacancy']['minSalary']);
                }
                if (isset($vacancy['toVacancy']['maxSalary'])) {
                    update_post_meta($post_id, '_carerix_max_salary', $vacancy['toVacancy']['maxSalary']);
                }
                // Store contact information
                if (isset($vacancy['toVacancy']['toContact'])) {
                    $contact = $vacancy['toVacancy']['toContact'];
                    if (isset($contact['firstName'])) {
                        update_post_meta($post_id, '_carerix_contact_first_name', $contact['firstName']);
                    }
                    if (isset($contact['lastName'])) {
                        update_post_meta($post_id, '_carerix_contact_last_name', $contact['lastName']);
                    }
                    if (isset($contact['emailAddress'])) {
                        update_post_meta($post_id, '_carerix_contact_email', $contact['emailAddress']);
                    }
                    if (isset($contact['phoneNumber'])) {
                        update_post_meta($post_id, '_carerix_contact_phone', $contact['phoneNumber']);
                    }
                }

                $created++;
                } catch (\Exception $e) {
                    $publicationId = $vacancy['publicationID'] ?? 'Unknown';
                    $errors[] = sprintf(
                        __('Failed to create post for publication ID %s: %s', 'carerix-sync'),
                        $publicationId,
                        $e->getMessage()
                    );
                }
            }
            
            // Add a small delay between batches to avoid CPU overload
            // Only delay if there are more batches to process
            if ($batchIndex < $totalBatches - 1) {
                // Small delay: 50ms per batch (allows ~20 batches per second)
                usleep(50000);
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
            'total_processed' => $totalVacancies,
            'batches_processed' => $totalBatches,
        ];
    }
}

