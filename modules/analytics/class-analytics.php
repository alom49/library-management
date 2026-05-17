<?php
/**
 * Analytics module — provides chart data for dashboards.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_Analytics {
    private SPST_DB_Reports $db;

    public function __construct() {
        $this->db = new SPST_DB_Reports();
    }

    public function get_issue_chart_data( int $months = 12 ): array {
        $raw    = $this->db->get_issue_trend( $months );
        $labels = array();
        $values = array();
        foreach ( $raw as $row ) {
            $labels[] = date_i18n( 'M Y', strtotime( $row->month . '-01' ) );
            $values[] = (int) $row->total;
        }
        return array( 'labels' => $labels, 'values' => $values );
    }

    public function get_popular_books( int $limit = 10 ): array {
        return $this->db->get_popular_books( $limit );
    }

    public function get_category_chart_data(): array {
        $raw    = $this->db->get_category_distribution();
        $labels = array();
        $values = array();
        foreach ( $raw as $row ) {
            $labels[] = $row->name;
            $values[] = (int) $row->book_count;
        }
        return array( 'labels' => $labels, 'values' => $values );
    }

    public function get_department_usage(): array {
        return $this->db->get_department_usage();
    }

    public function get_membership_growth_data( int $months = 12 ): array {
        $raw    = $this->db->get_membership_growth( $months );
        $labels = array();
        $values = array();
        foreach ( $raw as $row ) {
            $labels[] = date_i18n( 'M Y', strtotime( $row->month . '-01' ) );
            $values[] = (int) $row->total;
        }
        return array( 'labels' => $labels, 'values' => $values );
    }

    public function get_revenue_chart_data(): array {
        return $this->db->get_revenue_summary();
    }
}
