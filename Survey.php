<?php

class Survey extends CI_Model
{

    // Global Variables
    public $tbl = 'tbl_survey';

    // get data from table set in datatable
    function getData($postData = null)
    {

        $webData = $this->md->getWebData(); // Get Website Data
        ## Read value
        $draw = $postData['draw'];
        $start = $postData['start'];
        $rowperpage = $postData['length']; // Rows display per page
        $columnIndex = $postData['order'][0]['column']; // Column index
        $columnName = $postData['columns'][$columnIndex]['data']; // Column name
        $columnSortOrder = $postData['order'][0]['dir']; // asc or desc
        $searchValue = $postData['search']['value']; // Search value
        ## Search
        $searchQuery = "";
        if ($searchValue != '') {
            $searchQuery = " (c.title like '%" . $searchValue . "%' or s.question like '%" . $searchValue . "%' or s.input_type like '%" . $searchValue . "%') ";
        }

        ## Total number of records without filtering
        $this->db->select('count(*) as allcount');
        $this->db->from($this->tbl . ' s');
        $this->db->join('tbl_client c', 'c.client_id = s.client_id', 'left');
        $records = $this->db->get()->result();
        $totalRecords = $records[0]->allcount;

        ## Total number of record with filtering
        $this->db->select('count(*) as allcount');
        $this->db->from($this->tbl . ' s');
        $this->db->join('tbl_client c', 'c.client_id = s.client_id', 'left');
        if ($searchQuery != '')
            $this->db->where($searchQuery);
        $records = $this->db->get()->result();
        $totalRecordwithFilter = $records[0]->allcount;

        ## Fetch records
        $this->db->select('s.*, c.title as client_name');
        $this->db->from($this->tbl . ' s');
        $this->db->join('tbl_client c', 'c.client_id = s.client_id', 'left');
        if ($searchQuery != '')
            $this->db->where($searchQuery);
        $this->db->order_by("s.field_order", "asc");
        $this->db->order_by("s.survey_id", "desc");
        $this->db->limit($rowperpage, $start);
        $records = $this->db->get()->result();

        $data = array();
        foreach ($records as $record) {
            $options = json_decode($record->options, true);
            $optionsText = '';
            if ($options && is_array($options)) {
                $optionsText = implode(', ', array_column($options, 'text'));
            }

            $data[] = array(
                "client_name" => $record->client_name,
                "question" => $record->question,
                "input_type" => ucfirst($record->input_type),
                "options" => $optionsText,
                "is_required" => $record->is_required ? 'Yes' : 'No',
                "status" => $record->status ? 'Active' : 'Inactive',
                "datetime" => date(($webData ? $webData[0]->date_format : 'd-M-Y'), strtotime($record->created_at)),
                "edit" => '<a href="' . base_url('manage-survey/edit/' . $record->survey_id) . '"style="color: #003eff" data-toggle="tooltip" data-placement="bottom" data-original-title="Update Data"><i class="far fa-edit" ></i></a> &nbsp; &nbsp; ',
                "delete" => '<a id="deleteItem" data-itemid="' . $record->survey_id . '"  class="text-danger cursor-pointer" data-toggle="tooltip" data-placement="bottom"  data-original-title="Remove Data"><i class="far fa-trash-alt" ></i></a>'
            );
        }

        ## Response
        $response = array(
            "draw" => intval($draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $totalRecordwithFilter,
            "aaData" => $data
        );

        return $response;
    }

    // Get clients for dropdown
    function getClients()
    {
        $this->db->select('client_id, title');
        $this->db->from('tbl_client');
        $this->db->order_by('title', 'asc');
        return $this->db->get()->result();
    }

    // Get survey questions by client
    function getSurveyByClient($client_id)
    {
        $this->db->select('*');
        $this->db->from($this->tbl);
        $this->db->where('client_id', $client_id);
        $this->db->where('status', 1);
        $this->db->order_by('field_order', 'asc');
        return $this->db->get()->result();
    }
}
